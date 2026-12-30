KB.onChange('.js-project-creation-select-options', function (element) {
    var projectId = element.value;

    if (projectId === '0') {
        KB.find('.js-project-creation-options').hide();
    } else {
        KB.find('.js-project-creation-options').show();
    }

    var metadata = KB.find('.js-project-creation-metadata');

    if (JSON.parse(metadata.data('projectIds')).indexOf(parseInt(projectId, 10)) === -1) {
        metadata.hide();
    } else {
        metadata.show();
    }
});
