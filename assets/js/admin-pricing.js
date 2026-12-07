(function () {
	'use strict';

	function getInitialTab() {
		var hash = window.location.hash || '';
		if (hash.indexOf('#tab-') !== 0) {
			return 'all';
		}
		return hash.replace('#tab-', '') || 'all';
	}

	function filterRows(tab) {
		var rows = document.querySelectorAll('.spp-pricing-admin-page tr.spp-pricing-settings-row');
		rows.forEach(function (row) {
			var show = tab === 'all';
			if (tab === 'general') {
				show = row.classList.contains('spp-pricing-tab-general');
			} else if (tab.indexOf('plan-') === 0) {
				show = row.classList.contains('spp-pricing-tab-' + tab);
			}
			row.classList.toggle('is-hidden', !show);
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		var tabs = document.querySelectorAll('.spp-pricing-tabs .nav-tab');
		if (!tabs.length) {
			return;
		}

		var currentTab = getInitialTab();
		var activeTabFound = false;

		tabs.forEach(function (tab) {
			if (tab.getAttribute('data-spp-pricing-tab') === currentTab) {
				tabs.forEach(function (item) {
					item.classList.remove('nav-tab-active');
				});
				tab.classList.add('nav-tab-active');
				activeTabFound = true;
			}

			tab.addEventListener('click', function (event) {
				event.preventDefault();
				tabs.forEach(function (item) {
					item.classList.remove('nav-tab-active');
				});
				tab.classList.add('nav-tab-active');
				currentTab = tab.getAttribute('data-spp-pricing-tab') || 'all';
				window.location.hash = 'tab-' + currentTab;
				filterRows(currentTab);
			});
		});

		filterRows(activeTabFound ? currentTab : 'all');
	});
})();
