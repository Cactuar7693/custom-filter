/* global CF_Admin, jQuery */
(function ($) {
	'use strict';

	/* =========================================================
	   Index management
	   ========================================================= */
	function reindexRows() {
		$('#cf-filters-list .cf-filter-row').each(function (i) {
			$(this).attr('data-index', i);
			$(this).find('[name]').each(function () {
				var name = $(this).attr('name');
				// Replace index: cf_filters[OLD][key] → cf_filters[NEW][key]
				$(this).attr('name', name.replace(/cf_filters\[\d+\]/, 'cf_filters[' + i + ']'));
			});
		});
	}

	/* =========================================================
	   Conditional field visibility
	   ========================================================= */
	function toggleConditionalFields($row) {
		var labelType = $row.find('.cf-label-type-select').val();

		if (labelType === 'dropdown') {
			$row.find('.cf-field--dropdown-only').show();
			$row.find('.cf-field--selector-only').hide();
		} else {
			$row.find('.cf-field--dropdown-only').hide();
			$row.find('.cf-field--selector-only').show();
		}
	}

	function bindConditionalFields($row) {
		$row.find('.cf-label-type-select').on('change', function () {
			toggleConditionalFields($row);
		});
	}

	/* =========================================================
	   Row title update
	   ========================================================= */
	function bindTitleUpdate($row) {
		$row.find('.cf-taxonomy-select').on('change', function () {
			var label = $(this).find('option:selected').text().trim();
			$row.find('.cf-filter-row__title').text(label || 'New Filter');
		});
	}

	/* =========================================================
	   Toggle body
	   ========================================================= */
	function bindToggle($row) {
		$row.find('.cf-filter-row__toggle').on('click', function () {
			var $body = $row.find('.cf-filter-row__body');
			$body.toggle();
			$(this).text($body.is(':visible') ? '▲' : '▼');
		});
	}

	/* =========================================================
	   Remove row
	   ========================================================= */
	function bindRemove($row) {
		$row.find('.cf-filter-row__remove').on('click', function () {
			if (confirm('Remove this filter?')) {
				$row.remove();
				reindexRows();
			}
		});
	}

	/* =========================================================
	   Add new row
	   ========================================================= */
	function bindNewRow($row) {
		bindConditionalFields($row);
		bindTitleUpdate($row);
		bindToggle($row);
		bindRemove($row);
		toggleConditionalFields($row);
	}

	$('#cf-add-filter').on('click', function () {
		var $list     = $('#cf-filters-list');
		var count     = $list.find('.cf-filter-row').length;
		var template  = document.getElementById('cf-filter-row-template');
		var html      = template.innerHTML.replace(/__INDEX__/g, count);
		var $newRow   = $(html);

		$list.append($newRow);
		bindNewRow($newRow);
		reindexRows();
	});

	/* =========================================================
	   Init existing rows
	   ========================================================= */
	$('#cf-filters-list .cf-filter-row').each(function () {
		bindNewRow($(this));
	});

	/* =========================================================
	   Sortable
	   ========================================================= */
	if ($.fn.sortable) {
		$('#cf-filters-list').sortable({
			handle: '.cf-filter-row__drag',
			placeholder: 'cf-filter-row cf-filter-row--placeholder',
			stop: function () {
				reindexRows();
			}
		});
	}

}(jQuery));