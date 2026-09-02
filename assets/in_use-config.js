(function () {
    'use strict';

    var DEFAULT_MODE_OPTIONS = [
        ['contains', 'enthält'],
        ['exact', 'exakt'],
        ['list', 'Liste (kommagetrennt)']
    ];

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderModeSelect(name, modeLabels) {
        var options = modeLabels
            ? Object.keys(modeLabels).map(function (key) { return [key, modeLabels[key]]; })
            : DEFAULT_MODE_OPTIONS;

        var html = '<select class="form-control input-sm" name="' + escapeHtml(name) + '">';
        options.forEach(function (option) {
            html += '<option value="' + escapeHtml(option[0]) + '">' + escapeHtml(option[1]) + '</option>';
        });
        return html + '</select>';
    }

    function renderDbFieldset(tableName, columns, fieldPrefix, modeLabels) {
        var html = '<fieldset class="in-use-db-entry panel panel-default" data-table="' + escapeHtml(tableName) + '">';
        html += '<div class="panel-heading clearfix"><strong>' + escapeHtml(tableName) + '</strong>';
        html += '<button type="button" class="btn btn-danger btn-xs pull-right" data-remove-db-entry="1"><i class="rex-icon fa-trash"></i> Entfernen</button></div>';
        html += '<div class="panel-body">';

        if (!columns || columns.length === 0) {
            html += '<p class="help-block">Keine text-/blob-/json-artigen Spalten gefunden.</p>';
        } else {
            columns.forEach(function (column) {
                var fieldBase = fieldPrefix + '[' + tableName + '][columns][' + column.name + ']';
                html += '<div class="row in-use-column-row">';
                html += '<div class="col-sm-6"><label class="checkbox-inline">';
                html += '<input type="checkbox" name="' + escapeHtml(fieldBase + '[include]') + '" value="1" checked> ';
                html += '<code>' + escapeHtml(column.name) + '</code> <span class="text-muted">(' + escapeHtml(column.type) + ')</span>';
                html += '</label></div>';
                html += '<div class="col-sm-6">' + renderModeSelect(fieldBase + '[mode]', modeLabels) + '</div>';
                html += '</div>';
            });
        }

        html += '</div></fieldset>';

        return html;
    }

    document.addEventListener('DOMContentLoaded', function () {
        var root = document.getElementById('in-use-config-root');
        if (!root) {
            return;
        }

        var columnsMap = {};
        try {
            columnsMap = JSON.parse(root.getAttribute('data-db-columns') || '{}');
        } catch (e) {
            columnsMap = {};
        }

        var modeLabelsByPrefix = {};
        try {
            modeLabelsByPrefix = JSON.parse(root.getAttribute('data-mode-labels') || '{}');
        } catch (e) {
            modeLabelsByPrefix = {};
        }

        document.querySelectorAll('.in-use-db-repeater').forEach(function (repeater) {
            var fieldPrefix = repeater.getAttribute('data-field-prefix') || 'db';
            var modeLabels = modeLabelsByPrefix[fieldPrefix] || null;
            var select = repeater.querySelector('.in-use-db-table-select');
            var addButton = repeater.querySelector('.in-use-db-table-add');
            var entriesContainer = repeater.querySelector('.in-use-db-entries');

            if (addButton && select && entriesContainer) {
                addButton.addEventListener('click', function () {
                    var tableName = select.value;
                    if (!tableName) {
                        return;
                    }
                    if (entriesContainer.querySelector('[data-table="' + tableName.replace(/"/g, '\\"') + '"]')) {
                        return;
                    }

                    var wrapper = document.createElement('div');
                    wrapper.innerHTML = renderDbFieldset(tableName, columnsMap[tableName] || [], fieldPrefix, modeLabels);
                    entriesContainer.appendChild(wrapper.firstElementChild);
                    select.value = '';
                });
            }

            if (entriesContainer) {
                entriesContainer.addEventListener('click', function (event) {
                    var button = event.target.closest('[data-remove-db-entry]');
                    if (!button) {
                        return;
                    }
                    var fieldset = button.closest('.in-use-db-entry');
                    if (fieldset) {
                        fieldset.remove();
                    }
                });
            }
        });
    });
})();
