(function () {
	'use strict';

	const editor = document.querySelector('[data-spp-team-roster]');
	if (!editor) return;

	const options = editor.querySelector('[data-spp-player-options]');
	const list = editor.querySelector('[data-spp-roster-list]');
	const search = editor.querySelector('[data-spp-player-search]');
	const count = editor.querySelector('[data-spp-roster-count]');
	const empty = editor.querySelector('[data-spp-roster-empty]');
	const limitNotice = editor.querySelector('[data-spp-roster-limit]');
	const maximum = Number(editor.dataset.max || 50);

	function updateState() {
		const items = Array.from(list.children);
		count.textContent = String(items.length);
		empty.hidden = items.length > 0;
		items.forEach(function (item, index) {
			item.querySelector('[data-spp-move-up]').disabled = index === 0;
			item.querySelector('[data-spp-move-down]').disabled = index === items.length - 1;
		});
	}

	function addOption(playerId, label, status) {
		const option = document.createElement('option');
		option.value = playerId;
		option.dataset.status = status;
		option.textContent = label + ' — ' + status;
		options.appendChild(option);
	}

	function createRosterItem(option) {
		const item = document.createElement('li');
		item.dataset.playerId = option.value;
		item.dataset.playerLabel = option.textContent.replace(/\s+—\s+[^—]+$/, '');
		item.dataset.playerStatus = option.dataset.status || '';

		const input = document.createElement('input');
		input.type = 'hidden';
		input.name = 'spp_team_roster[]';
		input.value = option.value;

		const details = document.createElement('span');
		const name = document.createElement('strong');
		name.textContent = item.dataset.playerLabel;
		const status = document.createElement('small');
		status.textContent = item.dataset.playerStatus;
		details.append(name, status);

		const actions = document.createElement('span');
		actions.className = 'spp-team-roster-actions';
		const up = document.createElement('button');
		up.type = 'button'; up.className = 'button'; up.dataset.sppMoveUp = ''; up.textContent = '↑'; up.setAttribute('aria-label', 'Move player up');
		const down = document.createElement('button');
		down.type = 'button'; down.className = 'button'; down.dataset.sppMoveDown = ''; down.textContent = '↓'; down.setAttribute('aria-label', 'Move player down');
		const remove = document.createElement('button');
		remove.type = 'button'; remove.className = 'button-link-delete'; remove.dataset.sppRemovePlayer = ''; remove.textContent = 'Remove';
		actions.append(up, down, remove);
		item.append(input, details, actions);
		return item;
	}

	editor.querySelector('[data-spp-add-players]').addEventListener('click', function () {
		const selected = Array.from(options.selectedOptions);
		limitNotice.hidden = list.children.length + selected.length <= maximum;
		selected.slice(0, Math.max(0, maximum - list.children.length)).forEach(function (option) {
			list.appendChild(createRosterItem(option));
			option.remove();
		});
		updateState();
	});

	search.addEventListener('input', function () {
		const query = search.value.trim().toLowerCase();
		Array.from(options.options).forEach(function (option) {
			option.hidden = query !== '' && !option.textContent.toLowerCase().includes(query);
		});
	});

	list.addEventListener('click', function (event) {
		const button = event.target.closest('button');
		const item = event.target.closest('li[data-player-id]');
		if (!button || !item) return;
		if (button.hasAttribute('data-spp-remove-player')) {
			addOption(item.dataset.playerId, item.dataset.playerLabel, item.dataset.playerStatus);
			item.remove();
			limitNotice.hidden = true;
		} else if (button.hasAttribute('data-spp-move-up') && item.previousElementSibling) {
			list.insertBefore(item, item.previousElementSibling);
		} else if (button.hasAttribute('data-spp-move-down') && item.nextElementSibling) {
			list.insertBefore(item.nextElementSibling, item);
		}
		updateState();
	});

	updateState();
}());
