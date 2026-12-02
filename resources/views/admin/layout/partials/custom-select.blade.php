{{--
    Panel-wide custom select (Select2, already loaded by the layout).

    - Every <select> with more than 5 options becomes a searchable, theme-styled dropdown.
    - Selects filled later by AJAX/JS are enhanced as soon as they get more than 5 options.
    - Force it on any select with data-select2="true" (e.g. dynamic lists), skip it with
      class "no-select2" or data-select2="false".
    - Selects the page already turned into Select2 keep their own settings.
--}}
<style>
    :root {
        --cs-primary: #5873fe;
        --cs-primary-soft: rgba(88, 115, 254, 0.12);
        --cs-dark: #373757;
        --cs-border: #e7e7e7;
    }

    .select2-container--default .select2-selection--single,
    .select2-container--default .select2-selection--multiple {
        min-height: 42px;
        border: 1px solid var(--cs-border);
        border-radius: 4px;
        background-color: #fff;
        transition: border-color .15s ease, box-shadow .15s ease;
    }

    .select2-container--default .select2-selection--single {
        height: 42px;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 40px;
        padding-left: 12px;
        padding-right: 30px;
        color: #495057;
    }

    /* Same text style as the normal .form-control fields */
    .select2-container--default .select2-selection--single .select2-selection__rendered,
    .select2-container--default .select2-results__option,
    .select2-container--default .select2-search--dropdown .select2-search__field {
        font-family: 'Roboto', sans-serif;
        font-size: 1rem;
    }

    .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #8a8a9a;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px;
        right: 6px;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow b {
        border-color: var(--cs-dark) transparent transparent transparent;
    }

    .select2-container--default.select2-container--open .select2-selection--single .select2-selection__arrow b {
        border-color: transparent transparent var(--cs-dark) transparent;
    }

    .select2-container--default.select2-container--focus .select2-selection--single,
    .select2-container--default.select2-container--focus .select2-selection--multiple,
    .select2-container--default.select2-container--open .select2-selection--single,
    .select2-container--default.select2-container--open .select2-selection--multiple {
        border-color: var(--cs-primary);
        box-shadow: 0 0 0 3px var(--cs-primary-soft);
        outline: 0;
    }

    .select2-container--default.select2-container--disabled .select2-selection--single,
    .select2-container--default.select2-container--disabled .select2-selection--multiple {
        background-color: #f3f3f3;
        cursor: not-allowed;
    }

    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: var(--cs-primary);
        border-color: var(--cs-primary);
        color: #fff;
        border-radius: 50px;
        padding: 2px 10px;
        margin-top: 7px;
    }

    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: #fff;
        margin-right: 5px;
    }

    .select2-dropdown {
        border: 1px solid var(--cs-primary);
        border-radius: 4px;
        box-shadow: 0 8px 24px rgba(55, 55, 87, 0.15);
        overflow: hidden;
        z-index: 2000;
    }

    .select2-container--default .select2-search--dropdown {
        padding: 8px;
    }

    .select2-container--default .select2-search--dropdown .select2-search__field {
        height: 36px;
        padding: 6px 10px;
        border: 1px solid var(--cs-border);
        border-radius: 4px;
        outline: 0;
    }

    .select2-container--default .select2-search--dropdown .select2-search__field:focus {
        border-color: var(--cs-primary);
        box-shadow: 0 0 0 3px var(--cs-primary-soft);
    }

    .select2-container--default .select2-results > .select2-results__options {
        max-height: 260px;
    }

    .select2-container--default .select2-results__option {
        padding: 8px 12px;
    }

    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background-color: var(--cs-primary);
        color: #fff;
    }

    .select2-container--default .select2-results__option[aria-selected=true] {
        background-color: var(--cs-primary-soft);
        color: var(--cs-dark);
        font-weight: 500;
    }

    .select2-container--default .select2-results__option--highlighted[aria-selected=true] {
        background-color: var(--cs-primary);
        color: #fff;
    }

    /* Older page styles (.basic-form) set height:auto + extra padding, which made the box
       taller than the other inputs. Keep it the same 42px height as .form-control. */
    .basic-form .select2-container--default .select2-selection--single,
    .form-group .select2-container--default .select2-selection--single {
        height: 42px;
        border-color: var(--cs-border);
    }

    .basic-form .select2-container--default .select2-selection--single .select2-selection__rendered,
    .form-group .select2-container--default .select2-selection--single .select2-selection__rendered {
        padding-top: 0;
        padding-bottom: 0;
        line-height: 40px;
    }

    .basic-form .select2-container--default .select2-selection--single .select2-selection__arrow,
    .form-group .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px;
    }

    /* Never wider than its column; long selected text is cut with "..." */
    .select2-container {
        max-width: 100%;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* Long option text wraps instead of being cut off */
    .select2-container--default .select2-results__option {
        white-space: normal;
        word-break: break-word;
    }

    /* Mobile / tablet */
    @media (max-width: 767.98px) {
        .select2-container--default .select2-selection--single,
        .select2-container--default .select2-selection--multiple {
            min-height: 42px;
        }

        .select2-container--default .select2-selection--single,
        .basic-form .select2-container--default .select2-selection--single,
        .form-group .select2-container--default .select2-selection--single {
            height: 42px;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered,
        .basic-form .select2-container--default .select2-selection--single .select2-selection__rendered,
        .form-group .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 40px;
            font-size: 16px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow,
        .basic-form .select2-container--default .select2-selection--single .select2-selection__arrow,
        .form-group .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px;
        }

        /* 16px stops iPhone from zooming the page when the search box is tapped */
        .select2-container--default .select2-search--dropdown .select2-search__field {
            height: 42px;
            font-size: 16px;
        }

        /* Bigger tap targets */
        .select2-container--default .select2-results__option {
            padding: 12px 14px;
            font-size: 15px;
        }

        /* List fits on screen and leaves room for the keyboard */
        .select2-container--default .select2-results > .select2-results__options {
            max-height: 45vh;
            -webkit-overflow-scrolling: touch;
        }

        .select2-dropdown {
            max-width: calc(100vw - 16px);
        }

        select.form-control {
            font-size: 16px;
        }
    }

    /* Native selects (5 options or fewer) get the same focus colour */
    select.form-control:focus {
        border-color: var(--cs-primary);
        box-shadow: 0 0 0 3px var(--cs-primary-soft);
    }
</style>

<script>
    (function () {
        var MIN_OPTIONS = 5;

        // Pages may load their own jQuery / Select2 after the layout, so everything below is
        // applied to whichever jQuery + Select2 are active once the page has finished loading.
        function patchSelect2Change($) {
            // Select2 only fires a jQuery "change"; fire a real browser event instead so
            // addEventListener('change') handlers keep working (jQuery handlers still run too).
            try {
                var SelectAdapter = $.fn.select2.amd.require('select2/data/select');
                if (SelectAdapter.prototype.__nativeChangePatched) return;
                SelectAdapter.prototype.__nativeChangePatched = true;
                ['select', 'unselect'].forEach(function (method) {
                    var original = SelectAdapter.prototype[method];
                    SelectAdapter.prototype[method] = function () {
                        var $el = this.$element;
                        var el = $el[0];
                        var hadOwnTrigger = Object.prototype.hasOwnProperty.call($el, 'trigger');
                        var previousTrigger = $el.trigger;
                        $el.trigger = function (event) {
                            if (event === 'change' && el && typeof el.dispatchEvent === 'function') {
                                el.dispatchEvent(new Event('change', { bubbles: true }));
                                return $el;
                            }
                            return previousTrigger.apply($el, arguments);
                        };
                        try {
                            return original.apply(this, arguments);
                        } finally {
                            if (hadOwnTrigger) {
                                $el.trigger = previousTrigger;
                            } else {
                                delete $el.trigger;
                            }
                        }
                    };
                });
            } catch (e) {
                console.warn('custom-select: native change patch not applied', e);
            }
        }

        function patchVal($) {
            // $('#x').val('y') without .trigger('change') must still update the visible box.
            if ($.fn.val.__select2Patched) return;
            var originalVal = $.fn.val;
            $.fn.val = function () {
                var result = originalVal.apply(this, arguments);
                if (arguments.length) {
                    this.each(function () {
                        if (this.tagName === 'SELECT' && this.classList.contains('select2-hidden-accessible')) {
                            $(this).trigger('change.select2');
                        }
                    });
                }
                return result;
            };
            $.fn.val.__select2Patched = true;
        }

        function optionCount(select) {
            var count = 0;
            for (var i = 0; i < select.options.length; i++) {
                if (select.options[i].value !== '') count++;
            }
            return count;
        }

        function shouldEnhance(select) {
            if (select.classList.contains('select2-hidden-accessible')) return false;   // already Select2
            if (select.classList.contains('no-select2') || select.dataset.select2 === 'false') return false;
            if (select.size > 1) return false;                                          // list boxes
            if (select.closest && select.closest('.dataTables_length, .dataTables_filter, .flatpickr-calendar, .ui-datepicker, .no-select2-zone')) return false;
            if (select.dataset.select2 === 'true') return true;
            return optionCount(select) > MIN_OPTIONS;
        }

        function start($) {
            patchSelect2Change($);
            patchVal($);

            function enhance(select) {
                if (!shouldEnhance(select)) return;
                var $select = $(select);
                var $modal = $select.closest('.modal');
                var placeholderOption = $select.find('option[value=""]').first();
                var width = ($select.hasClass('form-control') || $select.closest('.form-group').length)
                    ? '100%'
                    : (select.style.width || 'resolve');
                try {
                    $select.select2({
                        width: width,
                        minimumResultsForSearch: 0,
                        dropdownParent: $modal.length ? $modal : $(document.body),
                        placeholder: placeholderOption.length ? (placeholderOption.text() || 'Select an option') : undefined,
                        allowClear: false
                    });
                } catch (e) {
                    console.warn('custom-select: could not enhance select', select, e);
                }
            }

            function enhanceAll(root) {
                var selects = (root || document).querySelectorAll('select');
                for (var i = 0; i < selects.length; i++) enhance(selects[i]);
            }

            // On touch screens don't open the keyboard automatically (it hides the list);
            // the search box is still there, the user taps it to type.
            var isTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);
            if (isTouch) {
                $(document).on('select2:open', function () {
                    setTimeout(function () {
                        var field = document.querySelector('.select2-container--open .select2-search__field');
                        if (field && document.activeElement === field) field.blur();
                    }, 0);
                });
            }

            window.applyCustomSelects = enhanceAll;
            enhanceAll(document);

            // Selects added or filled later (AJAX, modals, dynamic rows).
            if (!window.MutationObserver) return;
            var pending = false;
            new MutationObserver(function (mutations) {
                var relevant = mutations.some(function (m) {
                    for (var i = 0; i < m.addedNodes.length; i++) {
                        var n = m.addedNodes[i];
                        if (n.nodeType === 1 && (n.tagName === 'SELECT' || n.tagName === 'OPTION' || n.tagName === 'OPTGROUP' || (n.querySelector && n.querySelector('select')))) {
                            return true;
                        }
                    }
                    return false;
                });
                if (!relevant || pending) return;
                pending = true;
                setTimeout(function () {
                    pending = false;
                    enhanceAll(document);
                }, 50);
            }).observe(document.body, { childList: true, subtree: true });
        }

        var layoutJQuery = window.jQuery;
        window.addEventListener('load', function () {
            setTimeout(function () {
                // Prefer the jQuery the page ended up with, as long as it has Select2.
                var $ = (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) ? window.jQuery : layoutJQuery;
                if (!$ || !$.fn || !$.fn.select2) return;
                if ($ !== layoutJQuery && layoutJQuery && layoutJQuery.fn) patchVal(layoutJQuery);
                start($);
            }, 0);
        });
    })();
</script>
