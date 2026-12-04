(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    const API_AGENDA = 'models/agenda_medic_model.php';

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'timeGridWeek', // Vista semanal con horas por defecto
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        locale: 'es',
        slotMinTime: '07:00:00', // Hora de inicio del centro médico
        slotMaxTime: '24:00:00', // Cambio realizado: Se extiende hasta las 24 horas
        allDaySlot: false,
        buttonText: {
            today: 'Hoy',
            month: 'Mes',
            week: 'Semana',
            day: 'Día'
        },
        events: function(info, successCallback, failureCallback) {
            fetch(`${API_AGENDA}?start=${info.startStr}&end=${info.endStr}`)
                .then(response => response.json())
                .then(data => {
                    successCallback(data);
                })
                .catch(error => {
                    console.error('Error cargando eventos:', error);
                    failureCallback(error);
                });
        },
        eventClick: function(info) {
            const props = info.event.extendedProps;
            
            if (props.tipo === 'sesion') {
                // Si es una sesión, enviamos al gestor de sesiones de esa atención
                window.location.href = `sesiones.php?id=${props.id_atencion}`;
            } else {
                // Si es una cita general, enviamos al listado de citas (o donde gestiones citas)
                alert(`Cita: ${info.event.title}\nID: ${props.real_id}\nPara gestionar citas, vaya al módulo de Citas Programadas.`);
            }
        },
        eventDidMount: function(info) {
            // Agregar un tooltip con el título completo al pasar el mouse
            info.el.setAttribute('title', info.event.title);
        }
    });

    calendar.render();
});

})();
