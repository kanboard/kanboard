KB.component('chart-project-user-distribution', function (containerElement, options) {

    this.render = function () {
        var columns = [];
        var names = {};

        for (var i = 0; i < options.metrics.length; i++) {
            // Several users can have the same display name, so it cannot be used as the series ID
            var id = 'user' + i;

            columns.push([id, options.metrics[i].nb_tasks]);
            names[id] = options.metrics[i].user;
        }

        KB.dom(containerElement).add(KB.dom('div').attr('id', 'chart').build());

        c3.generate({
            data: {
                columns: columns,
                names: names,
                type : 'donut'
            }
        });
    };
});
