/* global clientharborPortability */
(function () {
	'use strict';
	var input = document.getElementById('clientharbor-portability-file');
	var source = document.getElementById('clientharbor-portability-json');
	var status = document.getElementById('clientharbor-portability-file-status');
	if (!input || !source || !status) {
		return;
	}
	input.addEventListener('change', function () {
		var file = input.files && input.files[0];
		var reader;
		if (!file) {
			return;
		}
		if (file.size > 2000000) {
			status.textContent = clientharborPortability.large;
			return;
		}
		reader = new FileReader();
		reader.addEventListener('load', function () {
			source.value = String(reader.result);
			status.textContent = clientharborPortability.loaded;
		});
		reader.addEventListener('error', function () {
			status.textContent = clientharborPortability.failed;
		});
		reader.readAsText(file);
	});
}());
