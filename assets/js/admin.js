/**
 * Admin JavaScript for Enrollment Workshop
 */

(function($) {
    'use strict';

    /**
     * Students Repeater
     */
    var EWStudentsRepeater = {
        init: function() {
            this.bindEvents();
            this.updateCount();
        },

        bindEvents: function() {
            $('#ew-add-student').on('click', this.addStudent.bind(this));
            $(document).on('click', '.ew-remove-student', this.removeStudent.bind(this));
        },

        addStudent: function(e) {
            if (e) {
                e.preventDefault();
            }

            var $repeater = $('#ew-students-repeater');
            var template = $('#ew-student-template').html();
            var index = $repeater.find('.ew-student-row').length;

            // Replace index placeholder
            template = template.replace(/\{\{index\}\}/g, index);

            $repeater.append(template);
            this.updateCount();

            return $repeater.find('.ew-student-row').last();
        },

        addStudentWithData: function(name, cedula, autorizado) {
            var $row = this.addStudent();
            $row.find('input[name*="[name]"]').val(name);
            $row.find('input[name*="[cedula]"]').val(cedula);
            $row.find('input[name*="[autorizado]"]').val(autorizado || '');
        },

        removeStudent: function(e) {
            e.preventDefault();

            $(e.target).closest('.ew-student-row').remove();
            this.reindex();
            this.updateCount();
        },

        reindex: function() {
            $('#ew-students-repeater .ew-student-row').each(function(index) {
                $(this).find('input').each(function() {
                    var name = $(this).attr('name');
                    name = name.replace(/\[\d+\]/, '[' + index + ']');
                    $(this).attr('name', name);
                });
            });
        },

        clearAll: function() {
            $('#ew-students-repeater').empty();
            this.updateCount();
        },

        updateCount: function() {
            var count = $('#ew-students-repeater .ew-student-row').length;
            var $counter = $('.ew-students-count');

            if ($counter.length === 0) {
                $counter = $('<div class="ew-students-count"></div>');
                $('#ew-students-repeater').after($counter);
            }

            if (count > 0) {
                $counter.text(count + ' estudiante(s) en la lista');
            } else {
                $counter.text('');
            }
        },

        getCount: function() {
            return $('#ew-students-repeater .ew-student-row').length;
        }
    };

    /**
     * CSV Import Handler
     */
    var EWCSVImport = {
        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            $('#ew-import-csv').on('click', this.handleImport.bind(this));
        },

        handleImport: function(e) {
            e.preventDefault();

            var $fileInput = $('#ew-csv-file');
            var $status = $('.ew-csv-status');
            var file = $fileInput[0].files[0];

            if (!file) {
                this.showStatus($status, 'Por favor seleccione un archivo CSV.', 'error');
                return;
            }

            if (!file.name.toLowerCase().endsWith('.csv')) {
                this.showStatus($status, 'El archivo debe ser CSV.', 'error');
                return;
            }

            // Warn on large files (> 1MB), reject very large files (> 5MB)
            if (file.size > 5 * 1024 * 1024) {
                this.showStatus($status, 'El archivo es muy grande (máx. 5 MB). Por favor divida en archivos más pequeños.', 'error');
                return;
            }

            if (file.size > 1024 * 1024) {
                var sizeMB = (file.size / (1024 * 1024)).toFixed(2);
                if (!confirm('El archivo es grande (' + sizeMB + ' MB). Esto podría tardar. ¿Continuar?')) {
                    this.showStatus($status, '', '');
                    return;
                }
            }

            var hasHeader = $('#ew-csv-has-header').is(':checked');
            var replaceExisting = $('#ew-csv-replace').is(':checked');

            this.showStatus($status, 'Procesando...', '');

            var reader = new FileReader();
            reader.onload = function(event) {
                EWCSVImport.parseCSV(event.target.result, hasHeader, replaceExisting, $status);
            };
            reader.onerror = function() {
                EWCSVImport.showStatus($status, 'Error al leer el archivo.', 'error');
            };
            reader.readAsText(file);
        },

        parseCSV: function(content, hasHeader, replaceExisting, $status) {
            var lines = content.split(/\r?\n/);
            var students = [];
            var startIndex = hasHeader ? 1 : 0;
            var errors = [];

            for (var i = startIndex; i < lines.length; i++) {
                var line = lines[i].trim();
                if (!line) continue;

                // Parse CSV line (handle quoted values)
                var values = this.parseCSVLine(line);

                if (values.length < 2) {
                    errors.push('Línea ' + (i + 1) + ': formato inválido');
                    continue;
                }

                var name = values[0].trim();
                var cedula = values[1].trim();
                var autorizado = values.length >= 3 ? values[2].trim() : '';

                if (name && cedula) {
                    students.push({ name: name, cedula: cedula, autorizado: autorizado });
                }
            }

            if (students.length === 0) {
                this.showStatus($status, 'No se encontraron estudiantes válidos en el archivo.', 'error');
                return;
            }

            // Clear existing if option is checked
            if (replaceExisting) {
                EWStudentsRepeater.clearAll();
            }

            // Add students
            var addedCount = 0;
            students.forEach(function(student) {
                EWStudentsRepeater.addStudentWithData(student.name, student.cedula, student.autorizado);
                addedCount++;
            });

            var message = addedCount + ' estudiante(s) importado(s) exitosamente.';
            if (errors.length > 0) {
                message += ' ' + errors.length + ' error(es).';
            }

            this.showStatus($status, message, 'success');

            // Clear file input
            $('#ew-csv-file').val('');
        },

        parseCSVLine: function(line) {
            var result = [];
            var current = '';
            var inQuotes = false;

            for (var i = 0; i < line.length; i++) {
                var char = line[i];

                if (char === '"') {
                    if (inQuotes && line[i + 1] === '"') {
                        current += '"';
                        i++;
                    } else {
                        inQuotes = !inQuotes;
                    }
                } else if ((char === ',' || char === ';') && !inQuotes) {
                    result.push(current);
                    current = '';
                } else {
                    current += char;
                }
            }

            result.push(current);
            return result;
        },

        showStatus: function($status, message, type) {
            $status.removeClass('success error').addClass(type).text(message);

            if (type === 'success') {
                setTimeout(function() {
                    $status.fadeOut(function() {
                        $(this).text('').show();
                    });
                }, 5000);
            }
        }
    };

    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        EWStudentsRepeater.init();
        EWCSVImport.init();
    });

})(jQuery);
