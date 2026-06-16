<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mi Calendario</title>
  <link rel="stylesheet" type="text/css" href="css/fullcalendar.min.css">
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/icon?family=Material+Icons">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
  <link rel="stylesheet" type="text/css" href="css/bootstrap.min.css">
  <link rel="stylesheet" type="text/css" href="css/home.css">
</head>
<body>

<?php
include('config.php');

$SqlEventos   = ("SELECT * FROM eventoscalendar ORDER BY fecha_inicio ASC");
$resulEventos = mysqli_query($con, $SqlEventos);
$eventos      = array();
$colorMap     = array(
  'orange' => '#FF5722',
  'amber' => '#FFC107',
  'lime' => '#8BC34A',
  'teal' => '#009688',
  'blue' => '#2196F3',
  'indigo' => '#9c27b0'
);

while ($dataEvento = mysqli_fetch_array($resulEventos)) {
  $colorEvento = $dataEvento['color_evento'];
  if (isset($colorMap[$colorEvento])) {
    $colorEvento = $colorMap[$colorEvento];
  }

  $eventos[] = array(
    'id' => $dataEvento['id'],
    'title' => $dataEvento['evento'],
    'start' => $dataEvento['fecha_inicio'],
    'end' => $dataEvento['fecha_fin'],
    'color' => $colorEvento
  );
}
?>

<main class="app-shell">
  <section class="calendar-hero">
    <div class="brand-lockup">
      <img src="https://www.murialdo.edu.ar/assets/img/logo/logo.png" alt="Logo Murialdo" class="brand-logo">
      <div>
      <p class="eyebrow">Agenda personal</p>
        <h1>Calendario Murialdino</h1>
        <p class="hero-copy">Organiza eventos, revisa tus próximos compromisos y arrastra fechas cuando cambie el plan.</p>
      </div>
    </div>
    <button type="button" class="btn btn-primary btn-new-event" data-toggle="modal" data-target="#exampleModal">
      <i class="fa fa-plus" aria-hidden="true"></i>
      Nuevo evento
    </button>
  </section>

  <div class="container-fluid calendar-layout">
    <div class="row">
      <div class="col-12 msjs">
        <?php include('msjs.php'); ?>
      </div>
    </div>

    <div class="row">
      <div class="col-lg-8 col-xl-9">
        <section class="calendar-panel">
          <div class="toolbar-card">
            <div>
              <span class="section-kicker">Vista calendario</span>
              <h2 id="title">Eventos programados</h2>
            </div>
            <div class="toolbar-actions">
              <div class="calendar-legend" aria-label="Referencias">
                <span><i class="legend-dot legend-personal"></i>Personal</span>
                <span><i class="legend-dot legend-christian"></i>Cristiano</span>
                <span><i class="legend-dot legend-murialdo"></i>Murialdino</span>
              </div>
              <div class="quick-actions" aria-label="Filtros de agenda">
                <button type="button" class="agenda-filter active" data-filter="all">Todos</button>
                <button type="button" class="agenda-filter" data-filter="today">Hoy</button>
                <button type="button" class="agenda-filter" data-filter="week">Semana</button>
              </div>
            </div>
          </div>
          <div id="calendar"></div>
        </section>
      </div>

      <aside class="col-lg-4 col-xl-3">
        <section class="agenda-panel">
          <div class="agenda-header">
            <span class="section-kicker">Agenda</span>
            <h2>Próximos eventos</h2>
          </div>

          <div class="agenda-date-box">
            <span id="selectedDayName">Hoy</span>
            <strong id="selectedDateLabel"></strong>
          </div>

          <div class="agenda-block">
            <h3>Día seleccionado</h3>
            <div id="selectedDayEvents" class="agenda-list"></div>
          </div>

          <div class="agenda-block">
            <h3>En agenda</h3>
            <div id="upcomingEvents" class="agenda-list"></div>
          </div>
        </section>
      </aside>
    </div>
  </div>
</main>

<?php
include('modalNuevoEvento.php');
include('modalUpdateEvento.php');
?>

<script src="js/jquery-3.0.0.min.js"></script>
<script src="js/popper.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script type="text/javascript" src="js/moment.min.js"></script>
<script type="text/javascript" src="js/fullcalendar.min.js"></script>
<script src="locales/es.js"></script>

<script type="text/javascript">
$(document).ready(function() {
  var userEvents = <?php echo json_encode($eventos, JSON_UNESCAPED_UNICODE); ?>;
  var commemorativeEvents = buildCommemorativeEvents(moment().year() - 1, moment().year() + 2);
  var calendarEvents = userEvents.concat(commemorativeEvents);
  var selectedDate = moment();

  function readableDate(date) {
    return moment(date).format('dddd D [de] MMMM');
  }

  function escapeHtml(text) {
    return $('<div>').text(text).html();
  }

  function dateId(prefix, year, slug) {
    return prefix + '-' + year + '-' + slug;
  }

  function fixedCommemoration(year, month, day, title, category, color, slug) {
    return {
      id: dateId(category, year, slug),
      title: title,
      start: moment([year, month - 1, day]).format('YYYY-MM-DD'),
      end: moment([year, month - 1, day]).add(1, 'days').format('YYYY-MM-DD'),
      color: color,
      editable: false,
      className: 'event-commemoration event-' + category,
      category: category,
      sourceLabel: category === 'murialdo' ? 'Murialdino' : 'Cristiano'
    };
  }

  function relativeCommemoration(easter, days, title, category, color, slug) {
    var date = easter.clone().add(days, 'days');
    return {
      id: dateId(category, date.year(), slug),
      title: title,
      start: date.format('YYYY-MM-DD'),
      end: date.clone().add(1, 'days').format('YYYY-MM-DD'),
      color: color,
      editable: false,
      className: 'event-commemoration event-' + category,
      category: category,
      sourceLabel: category === 'murialdo' ? 'Murialdino' : 'Cristiano'
    };
  }

  function easterSunday(year) {
    var a = year % 19;
    var b = Math.floor(year / 100);
    var c = year % 100;
    var d = Math.floor(b / 4);
    var e = b % 4;
    var f = Math.floor((b + 8) / 25);
    var g = Math.floor((b - f + 1) / 3);
    var h = (19 * a + b - d - g + 15) % 30;
    var i = Math.floor(c / 4);
    var k = c % 4;
    var l = (32 + 2 * e + 2 * i - h - k) % 7;
    var m = Math.floor((a + 11 * h + 22 * l) / 451);
    var month = Math.floor((h + l - 7 * m + 114) / 31);
    var day = ((h + l - 7 * m + 114) % 31) + 1;
    return moment([year, month - 1, day]);
  }

  function christKingSunday(year) {
    var advent = moment([year, 10, 27]);
    while (advent.day() !== 0) {
      advent.add(1, 'days');
    }
    return advent.subtract(7, 'days');
  }

  function buildCommemorativeEvents(startYear, endYear) {
    var events = [];
    var christianColor = '#0f766e';
    var murialdoColor = '#f59e0b';

    for (var year = startYear; year <= endYear; year++) {
      var easter = easterSunday(year);
      var christKing = christKingSunday(year);

      events = events.concat([
        fixedCommemoration(year, 1, 1, 'Santa Maria, Madre de Dios', 'christian', christianColor, 'madre-de-dios'),
        fixedCommemoration(year, 1, 6, 'Epifania del Senor', 'christian', christianColor, 'epifania'),
        relativeCommemoration(easter, -46, 'Miercoles de Ceniza', 'christian', christianColor, 'ceniza'),
        fixedCommemoration(year, 3, 19, 'San Jose', 'christian', christianColor, 'san-jose'),
        fixedCommemoration(year, 3, 19, 'Fundacion de la Congregacion de San Jose (1873)', 'murialdo', murialdoColor, 'fundacion-congregacion'),
        fixedCommemoration(year, 3, 25, 'Anunciacion del Senor', 'christian', christianColor, 'anunciacion'),
        relativeCommemoration(easter, -7, 'Domingo de Ramos', 'christian', christianColor, 'ramos'),
        relativeCommemoration(easter, -3, 'Jueves Santo', 'christian', christianColor, 'jueves-santo'),
        relativeCommemoration(easter, -2, 'Viernes Santo', 'christian', christianColor, 'viernes-santo'),
        relativeCommemoration(easter, -1, 'Sabado Santo', 'christian', christianColor, 'sabado-santo'),
        relativeCommemoration(easter, 0, 'Domingo de Pascua', 'christian', christianColor, 'pascua'),
        relativeCommemoration(easter, 7, 'Domingo de la Divina Misericordia', 'christian', christianColor, 'divina-misericordia'),
        relativeCommemoration(easter, 39, 'Ascension del Senor', 'christian', christianColor, 'ascension'),
        relativeCommemoration(easter, 49, 'Pentecostes', 'christian', christianColor, 'pentecostes'),
        relativeCommemoration(easter, 56, 'Santisima Trinidad', 'christian', christianColor, 'trinidad'),
        relativeCommemoration(easter, 60, 'Corpus Christi', 'christian', christianColor, 'corpus-christi'),
        relativeCommemoration(easter, 68, 'Sagrado Corazon de Jesus', 'christian', christianColor, 'sagrado-corazon'),
        fixedCommemoration(year, 3, 30, 'Pascua de San Leonardo Murialdo (1900)', 'murialdo', murialdoColor, 'pascua-murialdo'),
        fixedCommemoration(year, 5, 3, 'Canonizacion de San Leonardo Murialdo (1970)', 'murialdo', murialdoColor, 'canonizacion'),
        fixedCommemoration(year, 5, 8, 'Nuestra Senora de Lujan', 'christian', christianColor, 'lujan'),
        fixedCommemoration(year, 5, 18, 'Fiesta liturgica de San Leonardo Murialdo', 'murialdo', murialdoColor, 'fiesta-liturgica'),
        fixedCommemoration(year, 8, 15, 'Asuncion de la Virgen Maria', 'christian', christianColor, 'asuncion'),
        fixedCommemoration(year, 9, 20, 'Ordenacion sacerdotal de San Leonardo Murialdo (1851)', 'murialdo', murialdoColor, 'ordenacion'),
        fixedCommemoration(year, 10, 26, 'Nacimiento de San Leonardo Murialdo (1828)', 'murialdo', murialdoColor, 'nacimiento'),
        fixedCommemoration(year, 11, 1, 'Todos los Santos', 'christian', christianColor, 'todos-los-santos'),
        fixedCommemoration(year, 11, 2, 'Fieles Difuntos', 'christian', christianColor, 'fieles-difuntos'),
        fixedCommemoration(year, 11, 3, 'Beatificacion de San Leonardo Murialdo (1963)', 'murialdo', murialdoColor, 'beatificacion'),
        fixedCommemoration(year, 12, 8, 'Inmaculada Concepcion de Maria', 'christian', christianColor, 'inmaculada'),
        fixedCommemoration(year, 12, 25, 'Navidad del Senor', 'christian', christianColor, 'navidad')
      ]);

      events.push({
        id: dateId('christian', year, 'cristo-rey'),
        title: 'Cristo Rey del Universo',
        start: christKing.format('YYYY-MM-DD'),
        end: christKing.clone().add(1, 'days').format('YYYY-MM-DD'),
        color: christianColor,
        editable: false,
        className: 'event-commemoration event-christian',
        category: 'christian',
        sourceLabel: 'Cristiano'
      });
    }

    return events;
  }

  function eventVisibleOnDate(event, date) {
    var day = moment(date).startOf('day');
    var start = moment(event.start).startOf('day');
    var end = visibleEventEnd(event).startOf('day');
    return day.isSameOrAfter(start) && day.isSameOrBefore(end);
  }

  function visibleEventEnd(event) {
    return event.end ? moment(event.end).subtract(1, 'days') : moment(event.start);
  }

  function renderEmptyState(container, text) {
    container.html('<div class="agenda-empty"><i class="fa fa-calendar-o" aria-hidden="true"></i><span>' + text + '</span></div>');
  }

  function agendaItem(event) {
    var start = moment(event.start);
    var end = visibleEventEnd(event);
    var range = start.isSame(end, 'day') ? start.format('D MMM') : start.format('D MMM') + ' - ' + end.format('D MMM');

    return '<button type="button" class="agenda-item" data-id="' + event.id + '">' +
      '<span class="agenda-dot" style="background:' + event.color + '"></span>' +
      '<span class="agenda-content">' +
        '<strong>' + escapeHtml(event.title) + '</strong>' +
        '<small>' + range + (event.sourceLabel ? ' · ' + escapeHtml(event.sourceLabel) : '') + '</small>' +
      '</span>' +
    '</button>';
  }

  function renderAgenda(filter) {
    var today = moment().startOf('day');
    var list = calendarEvents.slice().sort(function(a, b) {
      return moment(a.start).valueOf() - moment(b.start).valueOf();
    });

    if (filter === 'today') {
      list = list.filter(function(event) {
        return eventVisibleOnDate(event, today);
      });
    }

    if (filter === 'week') {
      var weekEnd = today.clone().add(7, 'days');
      list = list.filter(function(event) {
        return moment(event.start).isSameOrBefore(weekEnd) && visibleEventEnd(event).isSameOrAfter(today);
      });
    }

    list = list.filter(function(event) {
      return visibleEventEnd(event).isSameOrAfter(today);
    }).slice(0, 8);

    var upcoming = $('#upcomingEvents');
    if (!list.length) {
      renderEmptyState(upcoming, 'No hay eventos para mostrar.');
    } else {
      upcoming.html(list.map(agendaItem).join(''));
    }

    var selectedList = calendarEvents.filter(function(event) {
      return eventVisibleOnDate(event, selectedDate);
    });

    var selectedContainer = $('#selectedDayEvents');
    if (!selectedList.length) {
      renderEmptyState(selectedContainer, 'Sin eventos este día.');
    } else {
      selectedContainer.html(selectedList.map(agendaItem).join(''));
    }

    $('#selectedDayName').text(selectedDate.isSame(moment(), 'day') ? 'Hoy' : selectedDate.format('dddd'));
    $('#selectedDateLabel').text(selectedDate.format('D [de] MMMM YYYY'));
  }

  $("#calendar").fullCalendar({
    header: {
      left: "prev,next today",
      center: "title",
      right: "month,agendaWeek,agendaDay"
    },
    buttonText: {
      today: 'Hoy',
      month: 'Mes',
      week: 'Semana',
      day: 'Día'
    },
    locale: 'es',
    defaultView: "month",
    height: 'auto',
    navLinks: true,
    editable: true,
    eventLimit: true,
    selectable: true,
    selectHelper: true,

    dayClick: function(date) {
      selectedDate = date.clone();
      renderAgenda($('.agenda-filter.active').data('filter'));
    },

    select: function(start, end) {
      $("#exampleModal").modal();
      $("input[name=fecha_inicio]").val(start.format('YYYY-MM-DD'));

      var valorFechaFin = end.clone().subtract(1, 'days').format('YYYY-MM-DD');
      $('input[name=fecha_fin]').val(valorFechaFin);
    },

    events: calendarEvents,

    eventRender: function(event, element) {
      if (event.category) {
        element.attr('title', event.sourceLabel + ': ' + event.title);
        return;
      }

      element
        .find(".fc-content")
        .prepend("<span id='btnCerrar' class='closeon material-icons' title='Eliminar evento'>&#xe5cd;</span>");

      element.find(".closeon").on("click", function(e) {
        e.stopPropagation();
        var pregunta = confirm("Deseas borrar este evento?");

        if (pregunta) {
          $("#calendar").fullCalendar("removeEvents", event.id);

          $.ajax({
            type: "POST",
            url: 'deleteEvento.php',
        data: {id:event.id},
            success: function() {
              userEvents = userEvents.filter(function(item) {
                return item.id != event.id;
              });
              calendarEvents = userEvents.concat(commemorativeEvents);
              renderAgenda($('.agenda-filter.active').data('filter'));
              $(".alert-danger").show();

              setTimeout(function () {
                $(".alert-danger").slideUp(500);
              }, 3000);
            }
          });
        }
      });
    },

    eventDrop: function(event) {
      if (event.category) {
        return;
      }

      var idEvento = event.id;
      var start = event.start.format('YYYY-MM-DD');
      var end = event.end ? event.end.format("YYYY-MM-DD") : start;

      $.ajax({
        url: 'drag_drop_evento.php',
        data: 'start=' + start + '&end=' + end + '&idEvento=' + idEvento,
        type: "POST",
        success: function () {
          userEvents = $("#calendar").fullCalendar('clientEvents').filter(function(item) {
            return !item.category;
          }).map(function(item) {
            return {
              id: item.id,
              title: item.title,
              start: item.start.format('YYYY-MM-DD'),
              end: item.end ? item.end.format('YYYY-MM-DD') : item.start.format('YYYY-MM-DD'),
              color: item.color
            };
          });
          calendarEvents = userEvents.concat(commemorativeEvents);
          renderAgenda($('.agenda-filter.active').data('filter'));
        }
      });
    },

    eventClick:function(event) {
      if (event.category) {
        selectedDate = event.start.clone();
        renderAgenda($('.agenda-filter.active').data('filter'));
        return;
      }

      var visibleEnd = event.end ? event.end.clone().subtract(1, 'days') : event.start.clone();

      $('input[name=idEvento]').val(event.id);
      $('input[name=evento]').val(event.title);
      $('input[name=fecha_inicio]').val(event.start.format('YYYY-MM-DD'));
      $('input[name=fecha_fin]').val(visibleEnd.format("YYYY-MM-DD"));
      $('input[name=color_evento][value="' + event.color + '"]').prop('checked', true);

      $("#modalUpdateEvento").modal();
    }
  });

  $('.agenda-filter').on('click', function() {
    $('.agenda-filter').removeClass('active');
    $(this).addClass('active');
    renderAgenda($(this).data('filter'));
  });

  $('.agenda-list').on('click', '.agenda-item', function() {
    var id = $(this).data('id').toString();
    var event = $("#calendar").fullCalendar('clientEvents', function(item) {
      return item.id.toString() === id;
    })[0];

    if (event) {
      $("#calendar").fullCalendar('gotoDate', event.start);
      $("#calendar").fullCalendar('changeView', 'agendaDay');
      selectedDate = event.start.clone();
      renderAgenda($('.agenda-filter.active').data('filter'));
    }
  });

  renderAgenda('all');

  setTimeout(function () {
    $(".alert").slideUp(300);
  }, 3000);
});
</script>

</body>
</html>
