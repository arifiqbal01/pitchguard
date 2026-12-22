<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class Queue {
    public static function register() {
        add_action('pitchguard_work',[self::class,'work']);
        add_filter('cron_schedules',function($list){
            $list['pitchguard_minute'] = ['interval'=>60,'display'=>'PitchGuard every minute'];
            return $list;
        });
    }

    // Only references enter the queue. Never serialize a submission into cron.
    public static function enqueue($mid,$form,$previous,$config,$status) {
        global $wpdb;
        return $wpdb->insert(AuditRepository::table(),[
            'ref'=>wp_generate_uuid4(),'created'=>current_time('mysql',true),
            'form'=>$form,'message'=>$mid,'previous'=>(int)$previous,'mode'=>'monitor',
            'flagged'=>0,'details'=>'{}','outcome'=>$status,'state'=>'queued',
            'version'=>$config['version']
        ]);
    }

    public static function work() {
        global $wpdb;
        if (!class_exists('Flamingo_Inbound_Message')) return;
        $t = AuditRepository::table();
        $start = microtime(true);
        do {
            $jobs = $wpdb->get_results("SELECT id,message,form,version,attempts FROM $t
                WHERE state='queued' AND available<=UNIX_TIMESTAMP() ORDER BY id LIMIT 50");
            foreach ($jobs as $job) {
                if (microtime(true)-$start > 15) return;
                // Compare and swap a two-minute lease. A crashed worker cannot strand jobs.
                $claimed = $wpdb->query($wpdb->prepare("UPDATE $t SET attempts=attempts+1,
                    available=UNIX_TIMESTAMP()+120 WHERE id=%d AND state='queued'
                    AND attempts=%d AND available<=UNIX_TIMESTAMP()",$job->id,$job->attempts));
                if (!$claimed) continue;
                $where = ['id'=>$job->id,'attempts'=>$job->attempts+1,'state'=>'queued'];
                try {
                    $config = get_option('pitchguard_v'.$job->version);
                    if (!$config || get_post_type($job->message)!=='flamingo_inbound') throw new \RuntimeException();
                    $message = new \Flamingo_Inbound_Message($job->message);
                    $values = ContactForm7::fields($message->fields,$config,(int)$job->form);
                    $result = ScoringEngine::evaluate($values,$config);
                    $result['version'] = $config['version'];
                    $wpdb->update($t,['details'=>wp_json_encode($result),'flagged'=>(int)$result['flag'],
                        'state'=>'done'],$where);
                } catch (\Throwable $e) {
                    if ($job->attempts>=4) $wpdb->update($t,['state'=>'failed'],$where);
                }
            }
        } while (count($jobs)===50);
    }
}
