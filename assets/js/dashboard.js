document.addEventListener('DOMContentLoaded', function () {

    const calendarEl = document.getElementById('calendar');

    const calendar = new FullCalendar.Calendar(calendarEl, {

        locale: 'pt-br',

        initialView: 'dayGridMonth',

        height: 650,

        events: [

            {
                title: 'Semana da Tecnologia',
                start: '2026-08-10'
            },

            {
                title: 'Palestra IA',
                start: '2026-08-20'
            }

        ]

    });

    calendar.render();

});