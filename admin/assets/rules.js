(() => {
    const editor = document.querySelector('.pitchguard .pg-editor');
    if (!editor) return;
    const search = editor.querySelector('#pg-search');
    const rows = Array.from(editor.querySelectorAll('.pg-row'));
    const add = editor.querySelector('#pg-add');
    const panel = editor.querySelector('#pg-new');
    add.hidden = false;
    add.addEventListener('click', () => {
        panel.open = true;
        panel.querySelector('[name=phrase]').focus();
    });
    editor.querySelector('#pg-search-label').hidden = false;
    function filter() {
        const query = search.value.trim().toLocaleLowerCase();
        let count = 0;
        for (const row of rows) {
            row.hidden = !row.querySelector('strong').textContent.toLocaleLowerCase().includes(query);
            if (!row.hidden) count++;
        }
        editor.querySelector('#pg-visible').textContent = count;
        editor.querySelector('#pg-empty').hidden = count !== 0;
    }
    search.addEventListener('input', filter);
    filter();
})();
