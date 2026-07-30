(function () {
    'use strict';

    var MONTHS = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];
    var MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var WEEKDAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
    var observer = null;

    function digitsOnly(value) {
        return String(value || '').replace(/\D/g, '');
    }

    function countryData() {
        var data = window.GFSFData && Array.isArray(window.GFSFData.countries) ? window.GFSFData.countries : [];
        if (!data.length) {
            return [
                { name: 'United States', iso2: 'us', dial: '1' },
                { name: 'Canada', iso2: 'ca', dial: '1' },
                { name: 'Philippines', iso2: 'ph', dial: '63' }
            ];
        }
        return data;
    }

    function i18n(key, fallback) {
        return window.GFSFData && window.GFSFData.i18n && window.GFSFData.i18n[key]
            ? window.GFSFData.i18n[key]
            : fallback;
    }

    function findCountry(iso2) {
        var countries = countryData();
        var target = String(iso2 || '').toLowerCase();
        var found = null;

        countries.some(function (country) {
            if (country.iso2 === target) {
                found = country;
                return true;
            }
            return false;
        });

        return found || countries[0];
    }

    function flagEmoji(iso2) {
        var code = String(iso2 || '').toUpperCase();
        if (!/^[A-Z]{2}$/.test(code)) {
            return '🌐';
        }
        return String.fromCodePoint(code.charCodeAt(0) + 127397, code.charCodeAt(1) + 127397);
    }

    function inferCountryFromValue(value, preferredIso) {
        var digits = digitsOnly(value);
        var countries = countryData();
        var preferred = findCountry(preferredIso);
        var matches;

        if (!digits) {
            return preferred;
        }

        if (preferred && digits.indexOf(String(preferred.dial)) === 0) {
            return preferred;
        }

        matches = countries.filter(function (country) {
            return digits.indexOf(String(country.dial)) === 0;
        }).sort(function (a, b) {
            return String(b.dial).length - String(a.dial).length;
        });

        if (!matches.length) {
            return preferred;
        }

        if (String(matches[0].dial) === '1') {
            return preferred && String(preferred.dial) === '1' ? preferred : findCountry('us');
        }

        return matches[0];
    }

    function phonePlaceholder(country) {
        var examples = {
            us: '(201) 555-0123',
            ca: '(416) 555-0123',
            ph: '917 123 4567',
            gb: '20 7946 0958',
            au: '412 345 678',
            nz: '21 123 4567',
            sg: '8123 4567',
            hk: '5123 4567',
            in: '98765 43210',
            jp: '90 1234 5678',
            de: '1512 3456789',
            fr: '6 12 34 56 78'
        };
        return examples[country.iso2] || 'Phone number';
    }

    function formatNationalPhone(value, iso2) {
        var digits = digitsOnly(value);
        if (!digits) {
            return '';
        }

        if (iso2 === 'us' || iso2 === 'ca') {
            digits = digits.slice(0, 10);
            if (digits.length <= 3) {
                return digits.length ? '(' + digits : '';
            }
            if (digits.length <= 6) {
                return '(' + digits.slice(0, 3) + ') ' + digits.slice(3);
            }
            return '(' + digits.slice(0, 3) + ') ' + digits.slice(3, 6) + '-' + digits.slice(6);
        }

        if (iso2 === 'ph' && digits.length >= 10) {
            return digits.slice(0, 3) + ' ' + digits.slice(3, 6) + ' ' + digits.slice(6, 10);
        }

        return (digits.match(/.{1,3}/g) || []).join(' ');
    }

    function updatePhoneButton(control) {
        var state = control._gfsfPhone;
        var flag = control.querySelector('[data-gfsf-country-flag="1"]');
        var dial = control.querySelector('[data-gfsf-country-dial="1"]');
        var button = control.querySelector('.gfsf-country-button');

        if (!state) {
            return;
        }
        if (flag) {
            flag.textContent = flagEmoji(state.country.iso2);
        }
        if (dial) {
            dial.textContent = '+' + state.country.dial;
        }
        if (button) {
            button.setAttribute('aria-label', state.country.name + ' +' + state.country.dial + '. ' + i18n('chooseCountry', 'Choose a country'));
            button.title = state.country.name;
        }
    }

    function updatePhoneState(control) {
        var state = control._gfsfPhone;
        var input = control.querySelector('[data-gfsf-phone="1"]');
        var hidden = control.querySelector('[data-gfsf-phone-value="1"]');
        var nationalDigits;
        var fullDigits;
        var valid;

        if (!state || !input || !hidden) {
            return;
        }

        nationalDigits = digitsOnly(input.value);
        fullDigits = String(state.country.dial) + nationalDigits;
        hidden.value = nationalDigits ? '+' + fullDigits : '';
        valid = fullDigits.length >= 7 && fullDigits.length <= 15;

        control.classList.toggle('is-valid', nationalDigits.length > 0 && valid);
        control.classList.toggle('is-invalid', nationalDigits.length > 0 && !valid);
    }

    function closeCountryDropdown(control) {
        var dropdown;
        var button;
        if (!control) {
            return;
        }
        dropdown = control.querySelector('[data-gfsf-country-dropdown="1"]');
        button = control.querySelector('.gfsf-country-button');
        if (dropdown) {
            dropdown.hidden = true;
        }
        if (button) {
            button.setAttribute('aria-expanded', 'false');
        }
        control.classList.remove('is-country-open');
    }

    function closeAllCountryDropdowns(except) {
        document.querySelectorAll('[data-gfsf-phone-control="1"].is-country-open').forEach(function (control) {
            if (control !== except) {
                closeCountryDropdown(control);
            }
        });
    }

    function buildCountryDropdown(control) {
        var dropdown = control.querySelector('[data-gfsf-country-dropdown="1"]');
        var countries = countryData();
        var search;
        var list;

        if (!dropdown || dropdown._gfsfBuilt) {
            return;
        }

        dropdown.innerHTML = '';
        search = document.createElement('input');
        search.type = 'search';
        search.className = 'gfsf-country-search';
        search.placeholder = i18n('searchCountries', 'Search countries');
        search.setAttribute('aria-label', i18n('searchCountries', 'Search countries'));

        list = document.createElement('div');
        list.className = 'gfsf-country-list';
        list.setAttribute('role', 'listbox');

        countries.forEach(function (country) {
            var option = document.createElement('button');
            var flag = document.createElement('span');
            var name = document.createElement('span');
            var dial = document.createElement('span');

            option.type = 'button';
            option.className = 'gfsf-country-option';
            option.dataset.iso2 = country.iso2;
            option.dataset.search = (country.name + ' ' + country.dial).toLowerCase();
            option.setAttribute('role', 'option');

            flag.className = 'gfsf-country-option__flag';
            flag.textContent = flagEmoji(country.iso2);
            flag.setAttribute('aria-hidden', 'true');

            name.className = 'gfsf-country-option__name';
            name.textContent = country.name;

            dial.className = 'gfsf-country-option__dial';
            dial.textContent = '+' + country.dial;

            option.appendChild(flag);
            option.appendChild(name);
            option.appendChild(dial);
            list.appendChild(option);
        });

        search.addEventListener('input', function () {
            var query = search.value.trim().toLowerCase();
            var visible = 0;
            var empty;

            list.querySelectorAll('.gfsf-country-option').forEach(function (option) {
                var matches = !query || option.dataset.search.indexOf(query) !== -1;
                option.hidden = !matches;
                if (matches) {
                    visible += 1;
                }
            });

            empty = dropdown.querySelector('.gfsf-country-empty');
            if (!empty) {
                empty = document.createElement('div');
                empty.className = 'gfsf-country-empty';
                empty.textContent = i18n('noCountries', 'No countries found.');
                dropdown.appendChild(empty);
            }
            empty.hidden = visible !== 0;
        });

        list.addEventListener('click', function (event) {
            var option = event.target.closest('.gfsf-country-option');
            var input;
            if (!option) {
                return;
            }

            control._gfsfPhone.country = findCountry(option.dataset.iso2);
            updatePhoneButton(control);
            input = control.querySelector('[data-gfsf-phone="1"]');
            if (input && input.dataset.customPlaceholder !== '1') {
                input.placeholder = phonePlaceholder(control._gfsfPhone.country);
            }
            if (input) {
                input.value = formatNationalPhone(input.value, control._gfsfPhone.country.iso2);
            }
            updatePhoneState(control);
            closeCountryDropdown(control);
            if (input) {
                input.focus();
            }
        });

        dropdown.appendChild(search);
        dropdown.appendChild(list);
        dropdown._gfsfBuilt = true;
    }

    function openCountryDropdown(control) {
        var dropdown = control.querySelector('[data-gfsf-country-dropdown="1"]');
        var button = control.querySelector('.gfsf-country-button');
        if (!dropdown || control.dataset.countryMode !== 'all') {
            return;
        }

        buildCountryDropdown(control);
        closeAllCountryDropdowns(control);
        dropdown.hidden = false;
        control.classList.add('is-country-open');
        if (button) {
            button.setAttribute('aria-expanded', 'true');
        }
        window.setTimeout(function () {
            var search = dropdown.querySelector('.gfsf-country-search');
            if (search) {
                search.focus();
            }
        }, 0);
    }

    function initializePhone(control) {
        var input;
        var hidden;
        var configured;
        var inferred;
        var savedDigits;
        var nationalDigits;

        if (!control || control._gfsfPhoneBound) {
            return;
        }

        input = control.querySelector('[data-gfsf-phone="1"]');
        hidden = control.querySelector('[data-gfsf-phone-value="1"]');
        if (!input || !hidden) {
            return;
        }

        configured = findCountry(control.dataset.defaultCountry || 'us');
        inferred = inferCountryFromValue(hidden.value || input.value, configured.iso2);
        savedDigits = digitsOnly(hidden.value || input.value);
        nationalDigits = savedDigits.indexOf(String(inferred.dial)) === 0 && hidden.value
            ? savedDigits.slice(String(inferred.dial).length)
            : savedDigits;

        control._gfsfPhone = { country: inferred };
        input.value = formatNationalPhone(nationalDigits, inferred.iso2);
        if (input.dataset.customPlaceholder !== '1') {
            input.placeholder = phonePlaceholder(inferred);
        }
        updatePhoneButton(control);
        updatePhoneState(control);
        control._gfsfPhoneBound = true;
    }

    function pad2(value) {
        return String(value).padStart(2, '0');
    }

    function parseYmd(value) {
        var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(value || ''));
        var date;
        if (!match) {
            return null;
        }
        date = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]), 12, 0, 0);
        if (date.getFullYear() !== Number(match[1]) || date.getMonth() !== Number(match[2]) - 1 || date.getDate() !== Number(match[3])) {
            return null;
        }
        return date;
    }

    function parseMdy(value) {
        var match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(String(value || ''));
        var date;
        if (!match) {
            return null;
        }
        date = new Date(Number(match[3]), Number(match[1]) - 1, Number(match[2]), 12, 0, 0);
        if (date.getFullYear() !== Number(match[3]) || date.getMonth() !== Number(match[1]) - 1 || date.getDate() !== Number(match[2])) {
            return null;
        }
        return date;
    }

    function formatYmd(date) {
        return date.getFullYear() + '-' + pad2(date.getMonth() + 1) + '-' + pad2(date.getDate());
    }

    function formatMdy(date) {
        return pad2(date.getMonth() + 1) + '/' + pad2(date.getDate()) + '/' + date.getFullYear();
    }

    function dateAtNoon(value) {
        return new Date(value.getFullYear(), value.getMonth(), value.getDate(), 12, 0, 0);
    }

    function withinDateRange(date, minDate, maxDate) {
        var normalized = dateAtNoon(date).getTime();
        return normalized >= dateAtNoon(minDate).getTime() && normalized <= dateAtNoon(maxDate).getTime();
    }

    function syncDobFromDisplay(control) {
        var input = control.querySelector('[data-gfsf-dob="1"]');
        var hidden = control.querySelector('[data-gfsf-dob-value="1"]');
        var date = input ? parseMdy(input.value) : null;
        var state = control._gfsfDob;

        if (!input || !hidden || !state) {
            return false;
        }

        if (date && withinDateRange(date, state.minDate, state.maxDate)) {
            hidden.value = formatYmd(date);
            state.selectedDate = date;
            state.cursorDate = new Date(date.getFullYear(), date.getMonth(), 1, 12, 0, 0);
            input.classList.remove('is-input-invalid');
            return true;
        }

        hidden.value = '';
        input.classList.toggle('is-input-invalid', input.value.trim() !== '');
        return false;
    }

    function formatDobTyping(value) {
        var digits = digitsOnly(value).slice(0, 8);
        if (digits.length <= 2) {
            return digits;
        }
        if (digits.length <= 4) {
            return digits.slice(0, 2) + '/' + digits.slice(2);
        }
        return digits.slice(0, 2) + '/' + digits.slice(2, 4) + '/' + digits.slice(4);
    }

    function makeButton(className, text, label) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = className;
        button.textContent = text;
        if (label) {
            button.setAttribute('aria-label', label);
        }
        return button;
    }

    function bindDatepickerAction(button, action) {
        button.addEventListener('click', function (event) {
            // The calendar is rendered as a portal under document.body. Stop the
            // click before re-rendering removes the clicked button from the DOM;
            // otherwise the document-level outside-click handler can mistake the
            // navigation click for a click outside the calendar and close it.
            event.preventDefault();
            event.stopPropagation();
            action(event);
        });
    }

    function renderDateHeader(picker, titleText, onTitle, onPrevious, onNext) {
        var header = document.createElement('div');
        var previous = makeButton('gfsf-datepicker__nav', '‹', i18n('previous', 'Previous'));
        var title = makeButton('gfsf-datepicker__title', titleText);
        var next = makeButton('gfsf-datepicker__nav', '›', i18n('next', 'Next'));

        bindDatepickerAction(previous, onPrevious);
        bindDatepickerAction(next, onNext);
        if (onTitle) {
            bindDatepickerAction(title, onTitle);
        } else {
            title.disabled = true;
        }

        header.className = 'gfsf-datepicker__header';
        header.appendChild(previous);
        header.appendChild(title);
        header.appendChild(next);
        picker.appendChild(header);
    }

    function renderDayView(control, picker, state) {
        var year = state.cursorDate.getFullYear();
        var month = state.cursorDate.getMonth();
        var weekdays = document.createElement('div');
        var grid = document.createElement('div');
        var firstWeekday = new Date(year, month, 1, 12, 0, 0).getDay();
        var daysInMonth = new Date(year, month + 1, 0, 12, 0, 0).getDate();
        var index;

        renderDateHeader(
            picker,
            MONTHS[month] + ' ' + year,
            function () {
                state.view = 'months';
                renderDatepicker(control);
            },
            function () {
                state.cursorDate = new Date(year, month - 1, 1, 12, 0, 0);
                renderDatepicker(control);
            },
            function () {
                state.cursorDate = new Date(year, month + 1, 1, 12, 0, 0);
                renderDatepicker(control);
            }
        );

        weekdays.className = 'gfsf-datepicker__weekdays';
        WEEKDAYS.forEach(function (weekday) {
            var cell = document.createElement('span');
            cell.textContent = weekday;
            weekdays.appendChild(cell);
        });
        picker.appendChild(weekdays);

        grid.className = 'gfsf-datepicker__days';
        for (index = 0; index < firstWeekday; index += 1) {
            var blank = document.createElement('span');
            blank.className = 'gfsf-datepicker__blank';
            grid.appendChild(blank);
        }

        for (index = 1; index <= daysInMonth; index += 1) {
            (function (day) {
                var date = new Date(year, month, day, 12, 0, 0);
                var button = makeButton('gfsf-datepicker__day', String(day));
                var today = new Date();

                button.disabled = !withinDateRange(date, state.minDate, state.maxDate);
                button.classList.toggle('is-selected', Boolean(state.selectedDate && formatYmd(state.selectedDate) === formatYmd(date)));
                button.classList.toggle('is-today', formatYmd(today) === formatYmd(date));
                bindDatepickerAction(button, function () {
                    var input = control.querySelector('[data-gfsf-dob="1"]');
                    var hidden = control.querySelector('[data-gfsf-dob-value="1"]');
                    state.selectedDate = date;
                    state.cursorDate = new Date(year, month, 1, 12, 0, 0);
                    if (input) {
                        input.value = formatMdy(date);
                        input.classList.remove('is-input-invalid');
                    }
                    if (hidden) {
                        hidden.value = formatYmd(date);
                    }
                    closeDatepicker(control);
                    if (input) {
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                        input.focus();
                    }
                });
                grid.appendChild(button);
            }(index));
        }
        picker.appendChild(grid);
    }

    function renderMonthView(control, picker, state) {
        var year = state.cursorDate.getFullYear();
        var grid = document.createElement('div');

        renderDateHeader(
            picker,
            String(year),
            function () {
                state.view = 'years';
                renderDatepicker(control);
            },
            function () {
                state.cursorDate = new Date(year - 1, state.cursorDate.getMonth(), 1, 12, 0, 0);
                renderDatepicker(control);
            },
            function () {
                state.cursorDate = new Date(year + 1, state.cursorDate.getMonth(), 1, 12, 0, 0);
                renderDatepicker(control);
            }
        );

        grid.className = 'gfsf-datepicker__months';
        MONTHS_SHORT.forEach(function (monthName, month) {
            var button = makeButton('gfsf-datepicker__choice', monthName);
            var first = new Date(year, month, 1, 12, 0, 0);
            var last = new Date(year, month + 1, 0, 12, 0, 0);
            var unavailable = last < state.minDate || first > state.maxDate;
            button.disabled = unavailable;
            button.classList.toggle('is-selected', Boolean(state.selectedDate && state.selectedDate.getFullYear() === year && state.selectedDate.getMonth() === month));
            bindDatepickerAction(button, function () {
                state.cursorDate = new Date(year, month, 1, 12, 0, 0);
                state.view = 'days';
                renderDatepicker(control);
            });
            grid.appendChild(button);
        });
        picker.appendChild(grid);
    }

    function yearRangeStart(year) {
        return year - ((year - 1) % 12);
    }

    function renderYearView(control, picker, state) {
        var year = state.cursorDate.getFullYear();
        var start = yearRangeStart(year);
        var end = start + 11;
        var grid = document.createElement('div');
        var current;

        renderDateHeader(
            picker,
            start + ' – ' + end,
            null,
            function () {
                state.cursorDate = new Date(year - 12, state.cursorDate.getMonth(), 1, 12, 0, 0);
                renderDatepicker(control);
            },
            function () {
                state.cursorDate = new Date(year + 12, state.cursorDate.getMonth(), 1, 12, 0, 0);
                renderDatepicker(control);
            }
        );

        grid.className = 'gfsf-datepicker__years';
        for (current = start; current <= end; current += 1) {
            (function (choiceYear) {
                var button = makeButton('gfsf-datepicker__choice', String(choiceYear));
                var first = new Date(choiceYear, 0, 1, 12, 0, 0);
                var last = new Date(choiceYear, 11, 31, 12, 0, 0);
                button.disabled = last < state.minDate || first > state.maxDate;
                button.classList.toggle('is-selected', Boolean(state.selectedDate && state.selectedDate.getFullYear() === choiceYear));
                bindDatepickerAction(button, function () {
                    state.cursorDate = new Date(choiceYear, state.cursorDate.getMonth(), 1, 12, 0, 0);
                    state.view = 'months';
                    renderDatepicker(control);
                });
                grid.appendChild(button);
            }(current));
        }
        picker.appendChild(grid);
    }

    function renderDatepicker(control) {
        var state = control._gfsfDob;
        var picker = state ? state.picker : null;
        if (!picker || !state) {
            return;
        }

        picker.innerHTML = '';
        if (state.view === 'years') {
            renderYearView(control, picker, state);
        } else if (state.view === 'months') {
            renderMonthView(control, picker, state);
        } else {
            renderDayView(control, picker, state);
        }

        if (control.classList.contains('is-datepicker-open')) {
            positionDatepicker(control);
        }
    }

    function positionDatepicker(control) {
        var state = control._gfsfDob;
        var picker = state ? state.picker : null;
        var anchor = control.querySelector('.gfsf-calendar-trigger') || control;
        var rect;
        var pickerRect;
        var viewportWidth;
        var viewportHeight;
        var left;
        var top;
        var margin = 8;

        if (!picker || picker.hidden || !anchor) {
            return;
        }

        viewportWidth = document.documentElement.clientWidth || window.innerWidth;
        viewportHeight = document.documentElement.clientHeight || window.innerHeight;
        rect = anchor.getBoundingClientRect();

        picker.style.visibility = 'hidden';
        picker.style.left = '0px';
        picker.style.top = '0px';
        pickerRect = picker.getBoundingClientRect();

        left = Math.min(Math.max(margin, rect.right - pickerRect.width), viewportWidth - pickerRect.width - margin);
        top = rect.bottom + margin;

        if (top + pickerRect.height > viewportHeight - margin && rect.top - pickerRect.height - margin >= margin) {
            top = rect.top - pickerRect.height - margin;
        }

        if (top < margin) {
            top = margin;
        }

        picker.style.left = Math.round(left) + 'px';
        picker.style.top = Math.round(top) + 'px';
        picker.style.visibility = '';
    }

    function allowedPresentDate(state) {
        var today = dateAtNoon(new Date());

        if (today > dateAtNoon(state.maxDate)) {
            return dateAtNoon(state.maxDate);
        }
        if (today < dateAtNoon(state.minDate)) {
            return dateAtNoon(state.minDate);
        }
        return today;
    }

    function resetEmptyDobCalendar(control) {
        var state = control._gfsfDob;
        var input = control.querySelector('[data-gfsf-dob="1"]');
        var hidden = control.querySelector('[data-gfsf-dob-value="1"]');
        var present;

        if (!state || state.selectedDate || (hidden && hidden.value) || (input && input.value.trim())) {
            return;
        }

        present = allowedPresentDate(state);
        state.cursorDate = new Date(present.getFullYear(), present.getMonth(), 1, 12, 0, 0);
        state.view = 'days';
    }

    function closeDatepicker(control) {
        var state;
        var picker;
        var trigger;

        if (!control) {
            return;
        }
        state = control._gfsfDob;
        picker = state ? state.picker : null;
        trigger = control.querySelector('.gfsf-calendar-trigger');

        if (picker) {
            picker.hidden = true;
            picker.classList.remove('gfsf-datepicker--portal');
            picker.style.left = '';
            picker.style.top = '';
            picker.style.visibility = '';
            if (control.isConnected && picker.parentNode !== control) {
                control.appendChild(picker);
            }
        }
        if (trigger) {
            trigger.setAttribute('aria-expanded', 'false');
        }
        control.classList.remove('is-datepicker-open');
    }

    function closeAllDatepickers(except) {
        document.querySelectorAll('[data-gfsf-dob-control="1"].is-datepicker-open').forEach(function (control) {
            if (control !== except) {
                closeDatepicker(control);
            }
        });
    }

    function openDatepicker(control) {
        var state = control._gfsfDob;
        var picker = state ? state.picker : null;
        var trigger = control.querySelector('.gfsf-calendar-trigger');

        if (!picker) {
            return;
        }

        closeAllDatepickers(control);
        // Empty DOB fields always start from the current allowed month. This
        // also prevents previous/next navigation from being remembered after
        // the popup is closed and opened again or after the page is reloaded.
        resetEmptyDobCalendar(control);
        renderDatepicker(control);
        picker._gfsfOwner = control;
        document.body.appendChild(picker);
        picker.classList.add('gfsf-datepicker--portal');
        picker.hidden = false;
        control.classList.add('is-datepicker-open');
        if (trigger) {
            trigger.setAttribute('aria-expanded', 'true');
        }
        positionDatepicker(control);
    }

    function initializeDob(control) {
        var input;
        var hidden;
        var picker;
        var minDate;
        var maxDate;
        var selectedDate;
        var cursorDate;
        var defaultDate;

        if (!control || control._gfsfDobBound) {
            return;
        }

        input = control.querySelector('[data-gfsf-dob="1"]');
        hidden = control.querySelector('[data-gfsf-dob-value="1"]');
        picker = control.querySelector('[data-gfsf-datepicker="1"]');
        if (!input || !hidden || !picker) {
            return;
        }

        minDate = parseYmd(control.dataset.minDate) || new Date(1900, 0, 1, 12, 0, 0);
        maxDate = parseYmd(control.dataset.maxDate) || new Date();
        selectedDate = parseYmd(hidden.value) || parseMdy(input.value);
        defaultDate = dateAtNoon(new Date());
        if (defaultDate > dateAtNoon(maxDate)) {
            defaultDate = dateAtNoon(maxDate);
        }
        if (defaultDate < dateAtNoon(minDate)) {
            defaultDate = dateAtNoon(minDate);
        }
        cursorDate = selectedDate
            ? new Date(selectedDate.getFullYear(), selectedDate.getMonth(), 1, 12, 0, 0)
            : new Date(defaultDate.getFullYear(), defaultDate.getMonth(), 1, 12, 0, 0);

        control._gfsfDob = {
            minDate: minDate,
            maxDate: maxDate,
            selectedDate: selectedDate,
            cursorDate: cursorDate,
            view: 'days',
            picker: picker
        };
        picker._gfsfOwner = control;
        if (!picker._gfsfInteractionBound) {
            // Keep all interaction inside the portal calendar from reaching the
            // document-level outside-click listener. This is required for both
            // normal shortcode embeds and dynamically inserted popup forms.
            picker.addEventListener('click', function (event) {
                event.stopPropagation();
            });
            picker.addEventListener('pointerdown', function (event) {
                event.stopPropagation();
            });
            picker._gfsfInteractionBound = true;
        }

        if (selectedDate) {
            input.value = formatMdy(selectedDate);
            hidden.value = formatYmd(selectedDate);
        }

        control._gfsfDobBound = true;
    }

    function initialize(root) {
        var scope = root && root.querySelectorAll ? root : document;

        if (scope.matches && scope.matches('[data-gfsf-phone-control="1"]')) {
            initializePhone(scope);
        }
        if (scope.matches && scope.matches('[data-gfsf-dob-control="1"]')) {
            initializeDob(scope);
        }

        scope.querySelectorAll('[data-gfsf-phone-control="1"]').forEach(initializePhone);
        scope.querySelectorAll('[data-gfsf-dob-control="1"]').forEach(initializeDob);
    }

    function isSmartNumericInput(target) {
        return target && target.matches && target.matches('[data-gfsf-phone="1"], [data-gfsf-dob="1"]');
    }

    function allowKeyboardShortcut(event) {
        return event.ctrlKey || event.metaKey || event.altKey || [
            'Backspace', 'Delete', 'Tab', 'Escape', 'Enter',
            'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown',
            'Home', 'End'
        ].indexOf(event.key) !== -1;
    }

    function insertDigitsAtSelection(input, digits) {
        var start = typeof input.selectionStart === 'number' ? input.selectionStart : input.value.length;
        var end = typeof input.selectionEnd === 'number' ? input.selectionEnd : start;
        var before = input.value.slice(0, start);
        var after = input.value.slice(end);
        input.value = before + digits + after;
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function handleSmartInput(input) {
        var control;

        if (input.matches('[data-gfsf-phone="1"]')) {
            control = input.closest('[data-gfsf-phone-control="1"]');
            initializePhone(control);
            if (!control || !control._gfsfPhone) {
                input.value = digitsOnly(input.value);
                return;
            }
            input.value = formatNationalPhone(input.value, control._gfsfPhone.country.iso2);
            updatePhoneState(control);
            return;
        }

        if (input.matches('[data-gfsf-dob="1"]')) {
            control = input.closest('[data-gfsf-dob-control="1"]');
            initializeDob(control);
            input.value = formatDobTyping(input.value);
            if (control && control._gfsfDob) {
                if (!input.value) {
                    control.querySelector('[data-gfsf-dob-value="1"]').value = '';
                    input.classList.remove('is-input-invalid');
                } else if (input.value.length === 10) {
                    syncDobFromDisplay(control);
                }
            }
        }
    }

    function preparePhoneSubmission(form) {
        var restores = [];

        form.querySelectorAll('[data-gfsf-phone-control="1"]').forEach(function (control) {
            var input;
            var hidden;
            initializePhone(control);
            updatePhoneState(control);
            input = control.querySelector('[data-gfsf-phone="1"]');
            hidden = control.querySelector('[data-gfsf-phone-value="1"]');
            if (input && hidden && input.name) {
                restores.push({ input: input, value: input.value });
                input.value = hidden.value;
            }
        });

        window.setTimeout(function () {
            restores.forEach(function (item) {
                if (item.input && item.input.isConnected) {
                    item.input.value = item.value;
                }
            });
        }, 0);
    }

    document.addEventListener('keydown', function (event) {
        if (!isSmartNumericInput(event.target) || allowKeyboardShortcut(event)) {
            return;
        }
        if (event.key.length === 1 && !/^\d$/.test(event.key)) {
            event.preventDefault();
        }
    }, true);

    document.addEventListener('beforeinput', function (event) {
        if (!isSmartNumericInput(event.target)) {
            return;
        }
        if (event.inputType && event.inputType.indexOf('insert') === 0 && event.data && /\D/.test(event.data)) {
            event.preventDefault();
        }
    }, true);

    document.addEventListener('paste', function (event) {
        var text;
        if (!isSmartNumericInput(event.target)) {
            return;
        }
        text = (event.clipboardData || window.clipboardData).getData('text');
        event.preventDefault();
        insertDigitsAtSelection(event.target, digitsOnly(text));
    }, true);

    document.addEventListener('drop', function (event) {
        if (isSmartNumericInput(event.target)) {
            event.preventDefault();
        }
    }, true);

    document.addEventListener('input', function (event) {
        if (isSmartNumericInput(event.target)) {
            handleSmartInput(event.target);
        }
    }, true);

    document.addEventListener('blur', function (event) {
        var control;
        if (event.target.matches && event.target.matches('[data-gfsf-phone="1"]')) {
            control = event.target.closest('[data-gfsf-phone-control="1"]');
            initializePhone(control);
            if (control && control._gfsfPhone) {
                event.target.value = formatNationalPhone(event.target.value, control._gfsfPhone.country.iso2);
                updatePhoneState(control);
            }
        }
        if (event.target.matches && event.target.matches('[data-gfsf-dob="1"]')) {
            control = event.target.closest('[data-gfsf-dob-control="1"]');
            initializeDob(control);
            if (control) {
                syncDobFromDisplay(control);
            }
        }
    }, true);

    document.addEventListener('click', function (event) {
        var countryButton = event.target.closest ? event.target.closest('.gfsf-country-button') : null;
        var calendarTrigger = event.target.closest ? event.target.closest('.gfsf-calendar-trigger') : null;
        var dobInput = event.target.closest ? event.target.closest('[data-gfsf-dob="1"]') : null;
        var picker = event.target.closest ? event.target.closest('[data-gfsf-datepicker="1"]') : null;
        var eventPath = typeof event.composedPath === 'function' ? event.composedPath() : [];
        var clickedInsidePicker = Boolean(picker) || eventPath.some(function (node) {
            return node && node.matches && node.matches('[data-gfsf-datepicker="1"]');
        });
        var phoneControl;
        var dobControl;

        if (countryButton) {
            phoneControl = countryButton.closest('[data-gfsf-phone-control="1"]');
            initializePhone(phoneControl);
            if (phoneControl && phoneControl.dataset.countryMode === 'all') {
                event.preventDefault();
                if (phoneControl.classList.contains('is-country-open')) {
                    closeCountryDropdown(phoneControl);
                } else {
                    openCountryDropdown(phoneControl);
                }
            }
            return;
        }

        if (calendarTrigger) {
            dobControl = calendarTrigger.closest('[data-gfsf-dob-control="1"]');
            initializeDob(dobControl);
            event.preventDefault();
            if (dobControl.classList.contains('is-datepicker-open')) {
                closeDatepicker(dobControl);
            } else {
                openDatepicker(dobControl);
            }
            return;
        }

        if (dobInput) {
            dobControl = dobInput.closest('[data-gfsf-dob-control="1"]');
            initializeDob(dobControl);
            if (!dobInput.disabled) {
                openDatepicker(dobControl);
            }
            return;
        }

        if (!event.target.closest || !event.target.closest('[data-gfsf-phone-control="1"]')) {
            closeAllCountryDropdowns(null);
        }

        if (!clickedInsidePicker && (!event.target.closest || !event.target.closest('[data-gfsf-dob-control="1"]'))) {
            closeAllDatepickers(null);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }
        closeAllCountryDropdowns(null);
        closeAllDatepickers(null);
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.querySelectorAll) {
            return;
        }
        form.querySelectorAll('[data-gfsf-dob-control="1"]').forEach(function (control) {
            initializeDob(control);
            syncDobFromDisplay(control);
        });
        preparePhoneSubmission(form);
    }, true);

    window.addEventListener('resize', function () {
        document.querySelectorAll('[data-gfsf-dob-control="1"].is-datepicker-open').forEach(positionDatepicker);
    });

    window.addEventListener('scroll', function () {
        document.querySelectorAll('[data-gfsf-dob-control="1"].is-datepicker-open').forEach(positionDatepicker);
    }, true);

    function start() {
        initialize(document);
        if (window.MutationObserver && document.body && !observer) {
            observer = new MutationObserver(function (mutations) {
                mutations.forEach(function (mutation) {
                    mutation.addedNodes.forEach(function (node) {
                        if (node.nodeType === 1) {
                            initialize(node);
                        }
                    });
                });
            });
            observer.observe(document.body, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }

    document.addEventListener('gform/post_render', function (event) {
        initialize(event.target || document);
    });

    if (window.jQuery) {
        window.jQuery(document).on('gform_post_render', function () {
            initialize(document);
        });

        // Elementor Pro inserts popup content after the initial page render.
        window.jQuery(document).on('elementor/popup/show', function () {
            window.setTimeout(function () {
                initialize(document);
            }, 0);
        });
    }
})();
