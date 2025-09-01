(function(){
    document.addEventListener('DOMContentLoaded', function(){
        // Helper: add a metal type row to the container (name is used as input value)
        // Generate a safe slug from a string (simple client-side fallback; server will sanitize again)
        function slugify(text){
            return text.toString().toLowerCase().trim()
                .replace(/[^a-z0-9\s-_]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-');
        }

        function addMetalRow(name){
            var container = document.getElementById('metal-types-container');
            if(!container) return;

            var displayName = name || '';
            var slugBase = slugify(displayName) || 'metal';
            var slug = slugBase;
            var idx = 1;
            // ensure uniqueness among existing rows
            while (container.querySelector('[data-slug="' + slug + '"]')){
                slug = slugBase + '-' + idx;
                idx++;
            }

            var row = document.createElement('div');
            row.className = 'metal-type-row';
            row.setAttribute('data-slug', slug);

            var input = document.createElement('input');
            input.type = 'text';
            input.name = 'autuskey_jlm_metal_types[' + slug + ']';
            input.value = displayName;
            input.placeholder = 'e.g. 18K Gold, Sterling Silver';
            row.appendChild(input);

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'remove-metal-type';
            btn.setAttribute('aria-label','Remove metal type');
            btn.textContent = '✕';
            row.appendChild(btn);

            container.appendChild(row);

            // Also add a corresponding purity input group so purity options remain keyed by slug
            var purityContainer = document.getElementById('purity-options-container');
            if(purityContainer){
                var group = document.createElement('div');
                group.className = 'purity-group';
                group.setAttribute('data-slug', slug);
                var h4 = document.createElement('h4');
                h4.textContent = displayName;
                var purityInput = document.createElement('input');
                purityInput.type = 'text';
                purityInput.name = 'autuskey_jlm_purity_options[' + slug + ']';
                purityInput.placeholder = 'e.g., 18K, 22K, 24K';
                purityInput.className = 'regular-text';
                group.appendChild(h4);
                group.appendChild(purityInput);
                var p = document.createElement('p');
                p.className = 'description';
                p.textContent = 'Comma-separated purity values for ' + displayName;
                group.appendChild(p);
                purityContainer.appendChild(group);
            }
        }

        // Update purity group header when metal name edit occurs
        function updatePurityHeaderForRow(row){
            if(!row) return;
            var slug = row.getAttribute('data-slug');
            var input = row.querySelector('input');
            if(!slug || !input) return;
            var purityContainer = document.getElementById('purity-options-container');
            if(!purityContainer) return;
            var group = purityContainer.querySelector('[data-slug="' + slug + '"]');
            if(group){
                var h4 = group.querySelector('h4');
                if(h4) h4.textContent = input.value || slug;
            }
        }

        // wire up add button
        var addBtn = document.getElementById('add-metal-type');
        if(addBtn){
            addBtn.addEventListener('click', function(e){
                var newInput = document.getElementById('new-metal-type-input');
                var val = newInput && newInput.value.trim();
                if(!val) return;
                addMetalRow(val);
                if(newInput) newInput.value = '';
            });
        }

        // listen for edits on metal name inputs to update purity headers dynamically
        document.body.addEventListener('input', function(e){
            var target = e.target;
            if(!target) return;
            var row = target.closest && target.closest('.metal-type-row');
            if(row && target.tagName && target.tagName.toLowerCase() === 'input'){
                updatePurityHeaderForRow(row);
            }
        });

        // delegate remove
        document.body.addEventListener('click', function(e){
                if(e.target && e.target.classList && e.target.classList.contains('remove-metal-type')){
                var row = e.target.closest('.metal-type-row');
                if(row){
                    var slug = row.getAttribute('data-slug');
                    row.parentNode.removeChild(row);
                    // remove matching purity group if present
                    var purityContainer = document.getElementById('purity-options-container');
                    if(purityContainer && slug){
                        var group = purityContainer.querySelector('[data-slug="' + slug + '"]');
                        if(group) group.parentNode.removeChild(group);
                    }
                }
            }
        });

        // If user focuses a metal input row that has no matching purity group, create one so they can add purities
        document.body.addEventListener('focusin', function(e){
            var target = e.target;
            if(!target) return;
            var row = target.closest && target.closest('.metal-type-row');
            if(row){
                var slug = row.getAttribute('data-slug');
                var purityContainer = document.getElementById('purity-options-container');
                if(purityContainer && slug){
                    var group = purityContainer.querySelector('[data-slug="' + slug + '"]');
                    if(!group){
                        // create an empty purity group for this slug
                        var h4 = document.createElement('h4');
                        h4.textContent = row.querySelector('input').value || slug;
                        var newGroup = document.createElement('div');
                        newGroup.className = 'purity-group';
                        newGroup.setAttribute('data-slug', slug);
                        newGroup.appendChild(h4);
                        var purityInput = document.createElement('input');
                        purityInput.type = 'text';
                        purityInput.name = 'autuskey_jlm_purity_options[' + slug + ']';
                        purityInput.placeholder = 'e.g., 18K, 22K, 24K';
                        purityInput.className = 'regular-text';
                        newGroup.appendChild(purityInput);
                        var p = document.createElement('p');
                        p.className = 'description';
                        p.textContent = 'Comma-separated purity values for ' + (row.querySelector('input').value || slug);
                        newGroup.appendChild(p);
                        purityContainer.appendChild(newGroup);
                    }
                }
            }
        });

        // live search on metal list
        var search = document.getElementById('metal-types-search');
        if(search){
            search.addEventListener('input', function(){
                var q = search.value.toLowerCase();
                var rows = document.querySelectorAll('#metal-types-container .metal-type-row');
                rows.forEach(function(r){
                    var input = r.querySelector('input');
                    if(!input) return;
                    var v = input.value.toLowerCase();
                    r.style.display = v.indexOf(q) !== -1 ? '' : 'none';
                });
            });
        }

        // Custom selects: convert native selects into a styled dropdown while keeping native select hidden for form submit
        function initCustomSelects(){
            var selects = document.querySelectorAll('.autuskey-jlm-form select');
            selects.forEach(function(sel){
                // already converted?
                if(sel.nextElementSibling && sel.nextElementSibling.classList && sel.nextElementSibling.classList.contains('custom-select')) return;

                var wrapper = document.createElement('div');
                wrapper.className = 'custom-select';

                var display = document.createElement('div');
                display.className = 'custom-select-display';
                display.tabIndex = 0;
                wrapper.appendChild(display);

                var list = document.createElement('ul');
                list.className = 'custom-select-options';

                Array.prototype.slice.call(sel.options).forEach(function(opt){
                    var li = document.createElement('li');
                    li.textContent = opt.textContent;
                    li.dataset.value = opt.value;
                    li.tabIndex = 0;
                    list.appendChild(li);
                });
                wrapper.appendChild(list);

                sel.parentNode.insertBefore(wrapper, sel.nextSibling);

                // sync display
                function refresh(){
                    var selected = sel.options[sel.selectedIndex];
                    display.textContent = selected ? selected.textContent : '- select -';
                }
                refresh();

                display.addEventListener('click', function(e){
                    list.classList.toggle('open');
                });

                // keyboard open/close
                display.addEventListener('keydown', function(ev){
                    if(ev.key === 'Enter' || ev.key === ' '){ ev.preventDefault(); list.classList.toggle('open'); }
                    if(ev.key === 'Escape'){ list.classList.remove('open'); }
                    if(ev.key === 'ArrowDown' || ev.key === 'ArrowUp'){
                        ev.preventDefault();
                        list.classList.add('open');
                        var item = list.querySelector('li');
                        if(item) item.focus();
                    }
                });

                // option click
                list.addEventListener('click', function(ev){
                    var li = ev.target.closest('li');
                    if(!li) return;
                    var v = li.dataset.value;
                    sel.value = v;
                    sel.dispatchEvent(new Event('change'));
                    refresh();
                    list.classList.remove('open');
                });

                // handle keyboard on list items
                list.addEventListener('keydown', function(ev){
                    var focused = document.activeElement;
                    if(focused.tagName.toLowerCase() !== 'li') return;
                    if(ev.key === 'Enter' || ev.key === ' '){ ev.preventDefault(); focused.click(); }
                    if(ev.key === 'ArrowDown'){ ev.preventDefault(); var next = focused.nextElementSibling; if(next) next.focus(); }
                    if(ev.key === 'ArrowUp'){ ev.preventDefault(); var prev = focused.previousElementSibling; if(prev) prev.focus(); }
                    if(ev.key === 'Escape'){ list.classList.remove('open'); display.focus(); }
                });

                // close when clicking outside
                document.addEventListener('click', function(ev){
                    if(!wrapper.contains(ev.target)){
                        list.classList.remove('open');
                    }
                });
            });
        }

        initCustomSelects();

    });
})();
