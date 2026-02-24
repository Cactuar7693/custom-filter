/* global CF_Data, jQuery */
(function ($) {
	'use strict';

	var $filter = $('.cf-filter');
	if (!$filter.length) return;

	var $form        = $filter.find('.cf-filter__form');
	var isAutosubmit = CF_Data.autosubmit === true || CF_Data.autosubmit === '1' || CF_Data.autosubmit === 1;


	/* ─── Dropdown toggle ───────────────────────────────────────────────── */
	$filter.on('click keypress', '.cf-filter__label--dropdown', function (e) {
		if (e.type === 'keypress' && e.which !== 13) return;
		var $label   = $(this);
		var $wrap    = $label.closest('.cf-filter__block').find('.cf-filter__list-wrap');
		var expanded = $label.attr('aria-expanded') === 'true';
		$label.attr('aria-expanded', String(!expanded));
		$wrap.slideToggle(200);
	});

	/* ─── Checkbox / radio-visual / label inputs ────────────────────────── */
	$filter.on('change', '.cf-filter__input', function () {
		var $input     = $(this);
		var $labelItem = $input.closest('.cf-filter__label-item');
		var $radioLbl  = $input.closest('.cf-filter__radio-label');

		if ($labelItem.length) $labelItem.toggleClass('is-active', $input.is(':checked'));
		if ($radioLbl.length)  $radioLbl.toggleClass('is-checked', $input.is(':checked'));

		var $block = $input.closest('.cf-filter__block');
		if ($block.data('logic') === 'single') {
			$block.find('.cf-filter__input').not($input).each(function () {
				$(this).prop('checked', false)
					.closest('.cf-filter__label-item').removeClass('is-active');
				$(this).closest('.cf-filter__radio-label').removeClass('is-checked');
			});
		}

		if (isAutosubmit) $form[0].submit();
	});

}(jQuery));