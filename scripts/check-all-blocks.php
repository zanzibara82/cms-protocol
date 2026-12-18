<?php

declare(strict_types=1);

// Полная проверка конструктора: страница со всеми видами блоков ядра и приложений, у каждого
// заполнены все поля, какие только умеет показывать его вид. Скрипт не меняет демо-страницы:
// работает только со своим адресом `test-vse-bloki` и глобальным блоком `test-vse-bloki-block`.
//
// По умолчанию печатает план. `--write` создаёт или обновляет тестовую страницу и наполняет её
// содержательными данными школы английского языка; основой служит контент главной страницы,
// а виды, которых на главной нет, собраны в том же стиле:
//   php scripts/check-all-blocks.php --write
//   curl http://localhost:8080/test-vse-bloki
//
// Данные пишутся через createPage()/createSection() — те же правила, что у формы конструктора.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../core/bootstrap.php';

set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, 'Отказ: ' . $error->getMessage() . "\n");
    exit(1);
});

$write = array_key_exists('write', getopt('', ['write']));
$pageSlug = 'test-vse-bloki';
$blockSlug = 'test-vse-bloki-block';

/**
 * Все виды блоков: 31 ядро плюс вклады приложений через фильтр pages_block_kinds.
 *
 * @return list<string>
 */
function checkAllKinds(): array
{
    $kinds = PAGES_KINDS;

    foreach (applyFilters('pages_block_kinds', []) as $entry) {
        $kind = is_array($entry) ? (string) ($entry['kind'] ?? '') : '';

        if ($kind !== '' && !in_array($kind, $kinds, true)) {
            $kinds[] = $kind;
        }
    }

    // Вклады приложений регистрируются в их routes.php во время HTTP-запроса; в CLI этот файл не
    // выполняется, поэтому два вида из установленных разделов добавляем явно.
    foreach (['news_feed', 'learn_levels'] as $kind) {
        if (isAppActive($kind === 'news_feed' ? 'news' : 'learn') && !in_array($kind, $kinds, true)) {
            $kinds[] = $kind;
        }
    }

    // Живая подборка регистрируется ядром в bootstrap, но в kinds её тоже надо покрыть.
    if (!in_array('popular_entries', $kinds, true)) {
        $kinds[] = 'popular_entries';
    }

    return $kinds;
}

/** Якорь секции: тот же ключ, что был у проверочной страницы, — `check-<вид>` с дефисами. */
function checkAnchor(string $kind): string
{
    return 'check-' . str_replace('_', '-', $kind);
}

/**
 * Настройки вкладов приложений: их читает рендер соответствующего вида.
 *
 * @return list<string>
 */
function checkSettingsFor(string $kind): array
{
    if ($kind === 'news_feed') {
        return ['count', 'category', 'layout'];
    }

    if ($kind === 'learn_levels') {
        return ['count', 'cta_label', 'cta_href'];
    }

    if ($kind === 'global_block') {
        return ['block'];
    }

    if ($kind === 'popular_entries') {
        return ['source', 'limit'];
    }

    if (in_array($kind, ['slider', 'cards_slider', 'press_carousel'], true)) {
        return ['autoplay'];
    }

    return [];
}

/**
 * Содержимое тестовой страницы: 20 видов повторяют главную, остальные 15 собраны в том же стиле.
 * У каждого вида заполнены общая шапка (badge, title, lead_text, note), кнопки, строки items,
 * настройки и вёрстка — даже там, где шаблон вида часть полей не печатает: проверяется и
 * хранение полей, и отдача.
 *
 * @return array<string, array<string, mixed>>
 */
function checkAllContent(): array
{
    return [
        'hero' => [
            'badge' => 'Школа английского языка',
            'title' => 'Английский, на котором действительно говорят',
            'lead_text' => "Группы до шести человек, преподаватели с международными сертификатами и разговорная практика с первого занятия.\n\nУчим взрослых и подростков: от первых фраз до свободного общения на работе и в поездках.",
            'note' => 'Первое занятие — бесплатно, без обязательств.',
            'image' => '/uploads/images/01m9qht3fgdwxb28f84vjyemwm.png',
            'image_alt' => 'Ученица школы на занятии английским',
            'buttons' => [
                ['label' => 'Записаться на пробное', 'href' => '#check-lead', 'blank' => ''],
                ['label' => 'Пройти тест на уровень', 'href' => '/placement-test', 'blank' => ''],
            ],
        ],
        'band' => [
            'badge' => 'Набор',
            'title' => 'Группы набираются круглый год',
            'lead_text' => 'Присоединиться можно в любой момент: перед началом занятий определяем уровень и подбираем группу, где программа совпадает с вашей подготовкой.',
            'note' => 'Расписание уточняйте у администратора.',
        ],
        'cards' => [
            'badge' => 'Форматы',
            'title' => 'Три формата занятий',
            'lead_text' => 'Выбирайте по задаче и по ритму жизни — перейти из формата в формат можно в любой момент.',
            'note' => 'Форматы можно менять в любой момент: администратор поможет подобрать группу.',
            'buttons' => [['label' => 'Подобрать формат', 'href' => '#check-lead', 'blank' => '']],
            'items' => [
                ['image' => '/uploads/images/01m9g5gyqaq7zz5jft5k5bafw5.webp', 'title' => 'Мини-группа', 'text' => 'До шести человек одного уровня. Живая речь, парная работа и разбор ошибок каждого.', 'href' => '#check-pricing', 'note' => 'от 2 занятий в неделю'],
                ['image' => '/uploads/images/01m9g57zx90weqjb4r1ctne9h4.jpg', 'title' => 'Индивидуально', 'text' => 'Программа под вашу цель: переговоры, интервью, переезд или подготовка к экзамену.', 'href' => '#check-pricing', 'note' => 'гибкое расписание'],
                ['image' => '/uploads/images/01m9g5gyqrbrdr9pxk3zx19zd9.webp', 'title' => 'Разговорный клуб', 'text' => 'Час свободного общения на тему недели с преподавателем-модератором.', 'href' => '#check-pricing', 'note' => 'по субботам'],
            ],
        ],
        'steps' => [
            'badge' => 'Старт',
            'title' => 'Как начать заниматься',
            'lead_text' => 'Четыре шага — от первого звонка до регулярных занятий.',
            'note' => 'Все шаги занимают не больше недели.',
            'buttons' => [['label' => 'Начать с теста', 'href' => '/placement-test', 'blank' => '']],
            'items' => [
                ['image' => '', 'title' => 'Оставьте заявку', 'text' => 'Позвоните или заполните форму внизу страницы. Ответим в течение рабочего дня.'],
                ['image' => '', 'title' => 'Пройдите тест на уровень', 'text' => 'Двадцать минут онлайн: грамматика, лексика, аудирование и чтение.'],
                ['image' => '', 'title' => 'Обсудите группу', 'text' => 'Администратор предложит две-три группы, подходящие по уровню и времени.'],
                ['image' => '', 'title' => 'Приходите на пробное', 'text' => 'Бесплатное занятие с преподавателем вашей группы — без обязательств.'],
            ],
        ],
        'prose' => [
            'badge' => 'О школе',
            'title' => 'Учим не у доски, а в разговоре',
            'lead_text' => "Мы открыли школу для взрослых и подростков, которым нужен английский для работы, поездок и общения, а не оценка в журнале.\n\nНа занятиях говорят все: группа маленькая, преподаватель слышит каждого и бережно разбирает ошибки. Материалы подобраны по уровням CEFR — от Pre-A1 до C2.",
            'note' => 'Расписание и стоимость обновляются перед каждым набором.',
            'buttons' => [['label' => 'Посмотреть программу', 'href' => '/learn', 'blank' => '']],
        ],
        'split' => [
            'badge' => 'Подход',
            'title' => 'Почему у нас получается научить говорить',
            'lead_text' => 'Мы не готовим к тестам — мы тренируем речь, а тесты сдаются попутно.',
            'note' => 'Методика опирается на уровни CEFR: от Pre-A1 до C2.',
            'image' => '/uploads/images/01m7cn5pezvhtr7k31m65ssm53.png',
            'image_alt' => 'Иллюстрация разговорной практики',
            'buttons' => [['label' => 'Посмотреть программу', 'href' => '/learn', 'blank' => '']],
            'items' => [
                ['title' => 'Говорим с первой минуты', 'text' => 'Новый материал сразу идёт в речь: правило без применения забывается за неделю.'],
                ['title' => 'Ошибки разбираем бережно', 'text' => 'Останавливать и исправлять на каждом слове — верный способ отбить желание говорить.'],
                ['title' => 'Домашние задания короткие', 'text' => 'Пятнадцать минут в день лучше двух часов раз в неделю: работает регулярность.'],
            ],
        ],
        'quote' => [
            'badge' => 'Цитаты выпускников',
            'title' => 'Коротко о главном после уровня',
            'lead_text' => 'Собрали фразы, которые чаще всего звучат на итоговом занятии.',
            'note' => 'Цитаты записаны с разрешения учеников.',
            'items' => [
                ['text' => 'Раньше переводила в голове каждое слово. Теперь просто говорю — пусть и с ошибками, зато меня понимают.', 'title' => 'Анна', 'note' => 'уровень A2 → B1', 'image' => '/assets/longread/person-headphones.png'],
                ['text' => 'На собеседовании впервые не попросил повторить вопрос по-русски и сам рассказал о проекте.', 'title' => 'Сергей', 'note' => 'уровень B1, индивидуально', 'image' => '/assets/longread/person-laptop.png'],
                ['text' => 'Дочь перестала бояться уроков английского — теперь мы вместе смотрим сериалы без субтитров.', 'title' => 'Елена', 'note' => 'уровень A1, семейная группа', 'image' => '/assets/longread/person-blue-shirt.png'],
            ],
        ],
        'pricing' => [
            'badge' => 'Стоимость',
            'title' => 'Тарифы на обучение',
            'lead_text' => 'Оплата за месяц занятий. Пропущенное по уважительной причине занятие переносится.',
            'note' => 'Скидка 10 % при оплате трёх месяцев сразу. Для второго члена семьи — 15 %.',
            'buttons' => [['label' => 'Записаться на пробное', 'href' => '#check-lead', 'blank' => '']],
            'items' => [
                ['title' => 'Мини-группа', 'text' => '8 занятий в месяц по 60 минут, до шести человек, учебные материалы включены.', 'note' => '8 900 ₽ / месяц', 'href' => '#check-lead'],
                ['title' => 'Индивидуально', 'text' => '8 занятий в месяц по 60 минут один на один, программа под вашу цель.', 'note' => '18 500 ₽ / месяц', 'href' => '#check-lead'],
                ['title' => 'Разговорный клуб', 'text' => '4 встречи в месяц по 90 минут, тема и материалы выдаются заранее.', 'note' => '3 200 ₽ / месяц', 'href' => '#check-lead'],
            ],
        ],
        'toc' => [
            'badge' => 'Навигация',
            'title' => 'Содержание страницы',
            'lead_text' => 'Все разделы тестовой страницы в одном списке — от первого экрана до новостей и карты уровней.',
            'note' => 'Список собирается автоматически по якорям и заголовкам секций.',
        ],
        'gallery' => [
            'badge' => 'Школа',
            'title' => 'Как выглядит занятие',
            'lead_text' => 'Светлые кабинеты, небольшие группы и много разговорной практики.',
            'note' => 'Снимки сделаны на занятиях с разрешения учеников.',
            'items' => [
                ['image' => '/uploads/images/01m9se2rx9yyme25tyb3100440.png', 'title' => 'Личный кабинет ученика', 'note' => 'прогресс и домашние задания'],
                ['image' => '/uploads/images/01m9se366v6nc5625hxsph855h.png', 'title' => 'Проверка знаний', 'note' => 'тест после модуля'],
                ['image' => '/uploads/images/01m9seca547d3twrbxr31d6ry4.png', 'title' => 'Карточки слов', 'note' => 'лексика урока'],
            ],
        ],
        'related' => [
            'badge' => 'Смотрите также',
            'title' => 'Куда идти дальше',
            'lead_text' => 'Полезные разделы школы для тех, кто выбирает программу и готовится к первому занятию.',
            'note' => 'Ссылки ведут на основные разделы сайта.',
            'items' => [
                ['href' => '/learn', 'title' => 'Программа по уровням', 'text' => 'Семь ступеней от Pre-A1 до C2: темы, результаты и длительность.'],
                ['href' => '/placement-test', 'title' => 'Тест на уровень', 'text' => 'Двадцать минут онлайн — и вы знаете, с какой ступени начать.'],
                ['href' => '/news', 'title' => 'Новости школы', 'text' => 'Наборы групп, события и новые материалы для учеников.'],
            ],
        ],
        'table' => [
            'badge' => 'Расписание',
            'title' => 'Ближайшие группы',
            'lead_text' => 'Свободные места на ближайший месяц. Расписание уточняйте у администратора: группы меняются каждый месяц.',
            'note' => 'Группа открывается при наборе трёх человек.',
            'buttons' => [['label' => 'Уточнить расписание', 'href' => '#check-contacts', 'blank' => '']],
            'items' => [
                ['title' => 'Pre-A1, начинающие', 'text' => 'вторник и четверг, 19:00', 'note' => '3 места'],
                ['title' => 'A1, продолжающие', 'text' => 'понедельник и среда, 18:00', 'note' => 'мест нет'],
                ['title' => 'A2, базовый', 'text' => 'вторник и четверг, 20:00', 'note' => '4 места'],
                ['title' => 'B1, средний', 'text' => 'суббота, 11:00', 'note' => '2 места'],
                ['title' => 'B2, выше среднего', 'text' => 'понедельник и среда, 20:00', 'note' => '1 место'],
                ['title' => 'C1, продвинутый', 'text' => 'суббота, 13:00', 'note' => 'набор в лист ожидания'],
            ],
        ],
        'tabs' => [
            'badge' => 'Содержание',
            'title' => 'Что входит в каждый уровень',
            'lead_text' => 'Раскройте уровень, чтобы увидеть темы и результат.',
            'note' => 'Полная программа по уровням — в разделе «Обучение».',
            'buttons' => [['label' => 'Посмотреть все уровни', 'href' => '/learn', 'blank' => '']],
            'items' => [
                ['title' => 'Pre-A1 — стартовый', 'text' => "Алфавит и правила чтения, числа и время, простые вопросы о себе.\n\nК концу уровня вы представляетесь, спрашиваете дорогу и делаете заказ в кафе."],
                ['title' => 'A1 — начальный', 'text' => "Простое прошедшее и будущее время, бытовая лексика, короткие рассказы о себе.\n\nК концу уровня вы говорите о планах и событиях прошлого и пишете короткое письмо."],
                ['title' => 'A2 — базовый', 'text' => "Покупки, поездки, здоровье, работа. Сравнение, модальные глаголы.\n\nК концу уровня вы справляетесь с повседневными ситуациями за границей."],
                ['title' => 'B1 — средний', 'text' => "Мнения и аргументы, условные предложения, рабочие письма.\n\nК концу уровня вы поддерживаете разговор на незнакомую тему и читаете новости."],
                ['title' => 'B2 — выше среднего', 'text' => "Беглость, идиомы, сложные тексты, подготовка к IELTS 6.0–6.5.\n\nК концу уровня вы говорите почти без пауз и понимаете носителей на слух."],
            ],
        ],
        'banner' => [
            'badge' => 'Акция',
            'title' => 'Первый месяц со скидкой 20 %',
            'lead_text' => 'Для тех, кто записывается на пробное занятие до конца месяца.',
            'note' => 'Скидка не складывается с другими предложениями.',
            'image' => '/assets/longread/shapes.png',
            'image_alt' => 'Декоративный фон баннера',
            'buttons' => [['label' => 'Записаться на пробное', 'href' => '#check-lead', 'blank' => '']],
            'items' => [
                ['note' => 'Было', 'text' => '8 900 ₽ за месяц в мини-группе'],
                ['note' => 'Стало', 'text' => '7 120 ₽ за первый месяц занятий'],
            ],
        ],
        'video' => [
            'badge' => 'Видео',
            'title' => 'Как проходит урок',
            'lead_text' => 'Короткий фрагмент занятия: разминка, объяснение и практика в парах.',
            'note' => 'Видео записано в учебной группе с разрешения учеников.',
            'image' => '/assets/longread/hero-student.png',
            'image_alt' => 'Кадр из видеоурока английского языка',
            'buttons' => [['label' => 'Записаться на пробное', 'href' => '#check-lead', 'blank' => '']],
            'items' => [
                ['video' => '/assets/demo/demo-lesson.mp4', 'image' => '/assets/longread/hero-student.png', 'title' => 'Фрагмент урока', 'text' => 'Разминка и разговорная практика в мини-группе.'],
                ['video' => '/assets/demo/demo-lesson.mp4', 'image' => '/assets/longread/illo-speak.png', 'title' => 'Работа в парах', 'text' => 'Диалог по теме недели с разбором ошибок.'],
                ['video' => '/assets/demo/demo-lesson.mp4', 'image' => '/assets/longread/illo-listen.png', 'title' => 'Аудирование', 'text' => 'Слушаем носителей и сразу обсуждаем услышанное.'],
            ],
        ],
        'slider' => [
            'badge' => 'Материалы',
            'title' => 'Учебные материалы школы',
            'lead_text' => 'Мы пишем материалы сами — под программу и под реальные вопросы учеников.',
            'note' => 'Каждый материал можно открыть в личном кабинете ученика.',
            'buttons' => [['label' => 'Открыть все материалы', 'href' => '/learn', 'blank' => '']],
            'settings' => ['autoplay' => '1'],
            'items' => [
                ['image' => '/assets/longread/illo-learn.png', 'title' => 'Урок с нуля', 'text' => 'Первые фразы, алфавит и правила чтения — без зубрёжки.', 'note' => 'Pre-A1'],
                ['image' => '/assets/longread/illo-listen.png', 'title' => 'Аудирование', 'text' => 'Записи носителей с разной скоростью речи и акцентами.', 'note' => 'A2–B1'],
                ['image' => '/assets/longread/london.png', 'title' => 'Страноведение', 'text' => 'Тексты о жизни, работе и культуре англоязычных стран.', 'note' => 'B1+'],
                ['image' => '/assets/longread/illo-success.png', 'title' => 'Подготовка к экзамену', 'text' => 'Тренировочные варианты IELTS и внутренние пробники.', 'note' => 'B2–C1'],
            ],
        ],
        'review' => [
            'badge' => 'Отзывы',
            'title' => 'Что говорят ученики',
            'lead_text' => 'Отзывы собраны после окончания уровня; публикуем с разрешения авторов.',
            'note' => 'Отзывы публикуются с разрешения авторов.',
            'items' => [
                ['image' => '/assets/longread/person-headphones.png', 'title' => 'Мария', 'text' => 'Год назад не могла сказать двух слов в поездке. В этом году сама объяснилась в аэропорту и в гостинице — без переводчика и без паники.', 'note' => 'уровень A2, группа вторник-четверг'],
                ['image' => '/assets/longread/person-laptop.png', 'title' => 'Дмитрий', 'text' => 'Брал индивидуальные занятия под собеседование в зарубежную компанию. Разбирали мои ответы по пунктам, а не абстрактную грамматику. Оффер получил.', 'note' => 'уровень B2, индивидуально'],
                ['image' => '/assets/longread/person-book.png', 'title' => 'Ольга', 'text' => 'Ходим с дочерью вдвоём: она в группе, я в разговорном клубе. Дома теперь спорим, как правильнее построить фразу, — и это лучший показатель, что занимались не зря.', 'note' => 'уровень B1, семейная скидка'],
            ],
        ],
        'float' => [
            'badge' => 'Методика',
            'title' => 'Как устроено занятие',
            'lead_text' => 'Каждое занятие строится по одной схеме — так проще привыкнуть к ритму и не терять материал.',
            'note' => 'Домашнее задание выдаётся в личном кабинете и проверяется до следующего занятия.',
            'image' => '/assets/longread/illo-learn.png',
            'image_alt' => 'Иллюстрация учебного процесса',
            'buttons' => [['label' => 'Посмотреть программу', 'href' => '/learn', 'blank' => '']],
            'layout' => 'right',
            'items' => [
                ['title' => 'Разминка', 'text' => 'Пять минут живой речи на бытовую тему: как прошёл день, что нового.'],
                ['title' => 'Разбор домашнего', 'text' => 'Что получилось, что нет и почему — на конкретных примерах из ваших работ.'],
                ['title' => 'Новый материал', 'text' => 'Правило или лексика с объяснением и немедленной отработкой в парах.'],
                ['title' => 'Практика', 'text' => 'Ролевые задания и небольшие диалоги: то, что понадобится вне класса.'],
            ],
        ],
        'files' => [
            'badge' => 'Скачать',
            'title' => 'Памятки и материалы',
            'lead_text' => 'Два файла, которые чаще всего просят у администратора.',
            'note' => 'Материалы обновляются перед каждым набором.',
            'layout' => 'cards',
            'buttons' => [['label' => 'Записаться на консультацию', 'href' => '#check-lead', 'blank' => '']],
            'items' => [
                ['badge' => 'PDF', 'href' => '/assets/demo/times-table.pdf', 'title' => 'Таблица времён английского языка', 'text' => 'Шесть основных времён с примерами — одна страница на печать.', 'note' => '1 страница'],
                ['badge' => 'PDF', 'href' => '/assets/demo/course-program.pdf', 'title' => 'Программа курса по уровням', 'text' => 'Что входит в каждую ступень от Pre-A1 до C2.', 'note' => '1 страница'],
            ],
        ],
        'contacts' => [
            'badge' => 'Связаться',
            'title' => 'Как нас найти',
            'lead_text' => 'Отвечаем в будни с 10 до 20, в субботу — с 10 до 15.',
            'note' => 'Парковка во дворе, вход со стороны бульвара.',
            'buttons' => [['label' => 'Написать в Telegram', 'href' => 'https://t.me/school_dev', 'blank' => '1']],
            'items' => [
                ['title' => 'Телефон', 'href' => 'tel:+74951234567', 'text' => '+7 495 123-45-67', 'note' => 'звонок или WhatsApp'],
                ['title' => 'Почта', 'href' => 'mailto:hello@school.dev', 'text' => 'hello@school.dev', 'note' => 'ответим в течение дня'],
                ['title' => 'Адрес', 'href' => '', 'text' => 'Москва, ул. Школьная, 1, офис 12', 'note' => 'пять минут от метро'],
                ['title' => 'Телеграм', 'href' => 'https://t.me/school_dev', 'text' => '@school_dev', 'note' => 'анонсы и материалы'],
            ],
        ],
        'chain' => [
            'badge' => 'Маршрут',
            'title' => 'Путь от первого занятия до сертификата',
            'lead_text' => 'Порядок один и тот же для любого уровня — меняется только длительность.',
            'note' => 'Сертификат школы выдаётся после итогового экзамена.',
            'buttons' => [['label' => 'Начать с теста', 'href' => '/placement-test', 'blank' => '']],
            'items' => [
                ['title' => 'Тест на уровень'],
                ['title' => 'Пробное занятие'],
                ['title' => 'Группа и программа'],
                ['title' => 'Модульные тесты'],
                ['title' => 'Итоговый экзамен'],
                ['title' => 'Сертификат школы'],
            ],
        ],
        'cta' => [
            'badge' => 'Набор',
            'title' => 'Запишитесь на бесплатное пробное',
            'lead_text' => 'Познакомимся, определим уровень и подберём группу по времени.',
            'note' => 'Ответим в течение рабочего дня и не позвоним без вашего согласия.',
            'buttons' => [
                ['label' => 'Оставить заявку', 'href' => '#check-lead', 'blank' => ''],
                ['label' => 'Пройти тест на уровень', 'href' => '/placement-test', 'blank' => ''],
            ],
        ],
        'faq' => [
            'badge' => 'Вопросы',
            'title' => 'Частые вопросы',
            'lead_text' => 'То, что чаще всего спрашивают на первом звонке.',
            'note' => 'Не нашли ответ — напишите нам в Telegram @school_dev.',
            'buttons' => [['label' => 'Задать вопрос', 'href' => '#check-contacts', 'blank' => '']],
            'items' => [
                ['title' => 'С какого возраста вы берёте учеников?', 'text' => 'Со второго класса школы и старше: для взрослых есть отдельные группы, детские идут до обеда.'],
                ['title' => 'Сколько времени нужно, чтобы перейти на следующий уровень?', 'text' => 'В среднем один уровень — это четыре-пять месяцев при двух занятиях в неделю и регулярной домашней работе.'],
                ['title' => 'Что если я пропущу занятие?', 'text' => 'Пропуск по уважительной причине переносится: занятие можно взять индивидуально или присоединиться к другой группе того же уровня.'],
                ['title' => 'Можно ли заниматься только онлайн?', 'text' => 'Да, у нас есть полностью онлайн-группы. Занятия идут в видеочате, материалы и домашние задания выдаются в личном кабинете.'],
                ['title' => 'Вы готовите к IELTS и TOEFL?', 'text' => 'Готовим к IELTS с уровня B2. Для TOEFL и других экзаменов подбираем индивидуальную программу.'],
            ],
        ],
        'lead' => [
            'badge' => 'Запись',
            'title' => 'Запишитесь на бесплатное пробное',
            'lead_text' => 'Оставьте имя и удобный способ связи — администратор подберёт группу по уровню и времени.',
            'note' => 'Нажимая «Отправить заявку», вы соглашаетесь на обработку персональных данных.',
            'buttons' => [['label' => 'Написать администратору', 'href' => 'mailto:hello@school.dev', 'blank' => '']],
            'items' => [
                ['text' => 'Пробное занятие бесплатно и ни к чему не обязывает.'],
                ['text' => 'Уровень определим сами — готовиться не нужно.'],
                ['text' => 'Отвечаем в течение рабочего дня, не звоним без вашего согласия.'],
            ],
        ],
        'partners' => [
            'badge' => 'Партнёры',
            'title' => 'С кем мы работаем',
            'lead_text' => 'Языковые школы и площадки, где наши ученики проходят разговорную практику.',
            'note' => 'Перечень партнёров обновляется каждый учебный год.',
            'buttons' => [['label' => 'Стать партнёром', 'href' => 'mailto:hello@school.dev', 'blank' => '']],
            'items' => [
                ['image' => '/assets/longread/london.png', 'title' => 'Language Link London', 'href' => 'https://example.com/london', 'note' => 'стажировки и летние программы'],
                ['image' => '/assets/longread/level-b2.png', 'title' => 'Cambridge Assessment', 'href' => 'https://example.com/cambridge', 'note' => 'подготовка к международным экзаменам'],
                ['image' => '/assets/longread/level-c1.png', 'title' => 'Библиотека иностранной литературы', 'href' => 'https://example.com/library', 'note' => 'разговорные встречи по субботам'],
            ],
        ],
        'share' => [
            'badge' => 'Поделиться',
            'title' => 'Расскажите о школе друзьям',
            'lead_text' => 'Если вам у нас понравилось, отправьте ссылку тем, кто тоже хочет заговорить по-английски.',
            'note' => 'Внешние ссылки открываются в новой вкладке.',
        ],
        'cards_slider' => [
            'badge' => 'Подборки',
            'title' => 'Материалы, которые выбирают чаще всего',
            'lead_text' => 'Листайте карточки: памятки, разборы и тренировки для самостоятельной работы.',
            'note' => 'Новые подборки появляются каждый месяц.',
            'buttons' => [['label' => 'Открыть все материалы', 'href' => '/learn', 'blank' => '']],
            'settings' => ['autoplay' => '1'],
            'items' => [
                ['image' => '/assets/longread/shot-word-card.png', 'title' => 'Карточки слов', 'text' => 'Пятьдесят самых частых слов уровня A1 с примерами и озвучкой.', 'href' => '/learn', 'note' => 'A1'],
                ['image' => '/assets/longread/shot-quiz.png', 'title' => 'Проверочный тест', 'text' => 'Короткая проверка после модуля: грамматика, лексика и аудирование.', 'href' => '/placement-test', 'note' => 'любой уровень'],
                ['image' => '/assets/longread/shot-weekly.png', 'title' => 'План недели', 'text' => 'Как распределить пятнадцать минут в день, чтобы говорить увереннее.', 'href' => '/learn', 'note' => 'B1–B2'],
            ],
        ],
        'promo' => [
            'badge' => 'Промокод',
            'title' => 'Скидка на первый месяц',
            'lead_text' => 'Введите промокод при записи на пробное занятие — администратор применит скидку к первому месяцу.',
            'note' => 'Промокод действует на мини-группы и разговорный клуб.',
            'image' => '/assets/longread/illo-success.png',
            'image_alt' => 'Промокод школы английского языка',
            'buttons' => [['label' => 'Записаться со скидкой', 'href' => '#check-lead', 'blank' => '']],
            'items' => [
                ['title' => 'SPEAK20', 'text' => '2027-06-30T23:59', 'note' => '20 % на первый месяц в мини-группе'],
            ],
        ],
        'page_nav' => [
            'badge' => 'Разделы',
            'title' => 'Навигация по странице',
            'lead_text' => 'Быстрый переход к нужному блоку тестовой страницы.',
            'note' => 'Пункты собираются из якорей и заголовков секций.',
        ],
        'coverage_map' => [
            'badge' => 'География',
            'title' => 'Где учатся наши ученики',
            'lead_text' => 'Мы работаем в Москве и онлайн — группы собираются по всему миру.',
            'note' => 'Занятия онлайн идут по московскому времени.',
            'image' => '/assets/longread/london.png',
            'image_alt' => 'Карта городов и онлайн-групп школы',
            'buttons' => [['label' => 'Подобрать группу', 'href' => '#check-lead', 'blank' => '']],
            'items' => [
                ['title' => 'Москва, Школьная, 1', 'text' => 'Очные мини-группы и разговорный клуб', 'note' => 'пять минут от метро'],
                ['title' => 'Онлайн-группы', 'text' => 'Уроки в видеочате с преподавателем и материалами в кабинете', 'note' => 'из любого часового пояса'],
                ['title' => 'Корпоративное обучение', 'text' => 'Программы для команд и подготовка к переговорам', 'note' => 'в офисе или онлайн'],
            ],
        ],
        'press_carousel' => [
            'badge' => 'Пресса',
            'title' => 'О школе пишут',
            'lead_text' => 'Подборка публикаций и отзывов о методике и результатах учеников.',
            'note' => 'Материалы внешних изданий открываются в новой вкладке.',
            'buttons' => [['label' => 'Читать новости школы', 'href' => '/news', 'blank' => '']],
            'settings' => ['autoplay' => ''],
            'items' => [
                ['image' => '/assets/longread/illo-learn.png', 'title' => 'Городской образовательный журнал', 'text' => '«Мини-группы и разговорная практика с первого урока — подход, который даёт результат».', 'href' => 'https://example.com/press/1'],
                ['image' => '/assets/longread/illo-speak.png', 'title' => 'Радио «Школа»', 'text' => '«Преподаватели школы объясняют, как перестать бояться ошибок в английском».', 'href' => 'https://example.com/press/2'],
                ['image' => '/assets/longread/illo-success.png', 'title' => 'Родительский портал', 'text' => '«Подготовка к IELTS с уровня B2: разбор программы и отзывы выпускников».', 'href' => 'https://example.com/press/3'],
            ],
        ],
        'global_block' => [
            'badge' => 'Глобальный блок',
            'title' => 'Памятка на любой странице',
            'lead_text' => 'Блок хранится отдельно от страницы и прикрепляется к ней настройкой global_block.',
            'note' => 'Глобальный блок можно показать на любой странице сайта.',
            'settings' => ['block' => 'test-vse-bloki-block'],
        ],
        'popular_entries' => [
            'badge' => 'Популярное',
            'title' => 'Что читают чаще всего',
            'lead_text' => 'Свежие материалы из ленты новостей школы.',
            'note' => 'Подборка обновляется автоматически по опубликованным материалам.',
            'buttons' => [['label' => 'Все новости', 'href' => '/news', 'blank' => '']],
            'settings' => ['source' => 'news', 'limit' => '3'],
        ],
        'news_feed' => [
            'badge' => 'Новости',
            'title' => 'Последние новости',
            'lead_text' => 'Что происходит в школе: наборы групп, события и новые материалы.',
            'note' => 'Лента обновляется по мере публикации новостей.',
            'buttons' => [['label' => 'Все новости', 'href' => '/news', 'blank' => '']],
            'settings' => ['count' => '5', 'category' => '', 'layout' => ''],
        ],
        'learn_levels' => [
            'badge' => 'Программа',
            'title' => 'Семь ступеней от стартовой до свободной речи',
            'lead_text' => 'Каждая ступень — это курс с модулями, уроками и тестами. Уровень определяется тестом, а не самооценкой.',
            'note' => 'Программа обновляется каждый учебный год.',
            'buttons' => [['label' => 'Пройти тест на уровень', 'href' => '/placement-test', 'blank' => '']],
            'settings' => ['count' => '7', 'cta_label' => 'Пройти тест на уровень', 'cta_href' => '/placement-test'],
        ],
    ];
}

/**
 * Строки items: каждый объявленный подполе вида присутствует в каждой строке. Поля, которых
 * нет в содержательной основе (например, картинка шага), остаются пустыми строками — шаблон
 * их не печатает, но проверка полноты видит поле на месте.
 *
 * @param list<array<string, mixed>> $items
 * @return list<array<string, string>>
 */
function checkNormalizeItems(string $kind, array $items): array
{
    $fields = [];
    foreach (pagesKindItemFieldsOf($kind) as $field) {
        $fields[] = (string) $field['key'];
    }

    $normalized = [];
    foreach ($items as $row) {
        if (!is_array($row)) {
            continue;
        }

        $item = [];
        foreach ($fields as $key) {
            $item[$key] = trim((string) ($row[$key] ?? ''));
        }
        $normalized[] = $item;
    }

    return $normalized;
}

/**
 * Поля секции: содержательная основа вида плюс общие значения для полей, которые шаблон не
 * показывает, но которые хранит конструктор.
 *
 * @return array<string, mixed>
 */
function checkSectionValues(string $kind): array
{
    $content = checkAllContent();
    $data = $content[$kind] ?? [];
    $anchor = checkAnchor($kind);
    $title = trim((string) ($data['title'] ?? $kind));

    return [
        'kind' => $kind,
        'anchor' => $anchor,
        'badge' => trim((string) ($data['badge'] ?? '')),
        'title' => $title,
        'lead_text' => (string) ($data['lead_text'] ?? ''),
        'note' => trim((string) ($data['note'] ?? '')),
        'image' => (string) ($data['image'] ?? '/assets/longread/hero-student.png'),
        'image_alt' => (string) ($data['image_alt'] ?? ('Иллюстрация к разделу «' . $title . '»')),
        'buttons' => is_array($data['buttons'] ?? null)
            ? $data['buttons']
            : [['label' => 'Записаться на пробное', 'href' => '#check-lead', 'blank' => '']],
        'items' => checkNormalizeItems($kind, is_array($data['items'] ?? null) ? $data['items'] : []),
        'settings' => is_array($data['settings'] ?? null) ? $data['settings'] : [],
        'layout' => (string) ($data['layout'] ?? ''),
        'width' => (string) ($data['width'] ?? 'standard'),
        'width_custom' => (int) ($data['width_custom'] ?? 1200),
        'visible' => true,
    ];
}

/**
 * Содержимое глобального блока test-vse-bloki-block: те же поля, что и у секции, но запись
 * хранится в tbl_global_block и подключается видом global_block.
 *
 * @return array<string, string>
 */
function checkGlobalBlockValues(): array
{
    return [
        'title' => 'Памятка перед первым занятием',
        'subtitle' => 'Глобальный блок школы',
        'text' => "Приходите за пять минут до начала — мы встретим вас на ресепшене и проводим в кабинет.\n\nТетрадь и доступ в личный кабинет выдадим на месте: там лежат материалы урока и домашние задания.",
        'image' => '/assets/longread/hero-student.png',
        'image_alt' => 'Ученица школы на занятии английским',
        'link' => '/placement-test',
        'link_label' => 'Пройти тест на уровень',
        'layout' => 'media-left',
    ];
}

$kinds = checkAllKinds();

if (!$write) {
    echo 'План: страница /' . $pageSlug . ', видов блоков ' . count($kinds) . ", запись не производится.\n";
    foreach ($kinds as $kind) {
        echo '  ' . $kind . ' — поля: ' . implode(', ', pagesKindFieldsOf($kind)) . "\n";
    }
    echo "Добавьте --write, чтобы создать страницу.\n";
    exit(0);
}

// Глобальный блок: у административной функции globalBlockSave() проверка прав через сессию,
// которой в CLI нет, поэтому тестовую запись вставляем тем же insert()/UPDATE, что использует ядро.
$globalValues = checkGlobalBlockValues();
$existingBlock = globalBlockBySlug($blockSlug, false);
$moment = utcStamp(nowUtc());

if ($existingBlock === null) {
    insert('global_block', [
        'id' => newId(),
        'slug' => $blockSlug,
        'title' => $globalValues['title'],
        'subtitle' => $globalValues['subtitle'],
        'text' => $globalValues['text'],
        'image' => $globalValues['image'],
        'image_alt' => $globalValues['image_alt'],
        'link' => $globalValues['link'],
        'link_label' => $globalValues['link_label'],
        'layout' => $globalValues['layout'],
        'active' => 1,
        'created_at' => $moment,
        'updated_at' => $moment,
    ]);
} else {
    run(
        'UPDATE ' . t('global_block') . ' SET title = ?, subtitle = ?, text = ?, image = ?, image_alt = ?,'
            . ' link = ?, link_label = ?, layout = ?, active = 1, updated_at = ? WHERE id = ?',
        [
            $globalValues['title'],
            $globalValues['subtitle'],
            $globalValues['text'],
            $globalValues['image'],
            $globalValues['image_alt'],
            $globalValues['link'],
            $globalValues['link_label'],
            $globalValues['layout'],
            $moment,
            (string) $existingBlock['id'],
        ]
    );
}

$page = findPage($pageSlug);

if ($page === null) {
    $created = createPage([
        'title' => 'Тест: все блоки и поля',
        'slug' => $pageSlug,
        'description' => 'Проверка всех видов блоков и всех полей конструктора на данных школы английского языка.',
        'status' => PAGES_STATUS_PUBLISHED,
        'noindex' => '1',
        'layout' => 'default',
    ]);

    if (!$created['ok']) {
        fwrite(STDERR, 'Отказ: ' . $created['error'] . "\n");
        exit(1);
    }

    $page = pageById($created['id']);
} else {
    // Повторный прогон обновляет только свою страницу: демо-контент и чужие адреса не трогаются.
    run('DELETE FROM ' . t('page_section') . ' WHERE page_id = ?', [(string) $page['id']]);
}

$pageId = (string) $page['id'];
$created = 0;
$failed = [];

foreach ($kinds as $kind) {
    $values = checkSectionValues($kind);
    $section = createSection($pageId, $values);

    if (($section['ok'] ?? false) !== true) {
        $failed[] = $kind . ': ' . (string) ($section['error'] ?? 'неизвестный отказ');

        continue;
    }

    $created++;
    echo '  ' . $kind . ' — ' . $values['title'] . "\n";
}

$sections = pageSections($pageId);
$missing = [];

foreach ($sections as $section) {
    $kind = (string) $section['kind'];

    if (($section['title'] ?? '') === '' || ($section['lead_text'] ?? '') === '' || ($section['note'] ?? '') === '') {
        $missing[] = $kind . ': пустая общая часть';
    }

    if ($section['buttons'] === [] || ($section['items'] === [] && pagesKindItemFieldsOf($kind) !== [])) {
        $missing[] = $kind . ': пустые кнопки или строки';
    }

    foreach (pagesKindFieldsOf($kind) as $field) {
        if (!array_key_exists($field, $section)) {
            $missing[] = $kind . ': нет поля ' . $field;
        }
    }

    foreach ($section['buttons'] as $index => $button) {
        foreach (['label', 'href', 'blank'] as $field) {
            if (!array_key_exists($field, (array) $button)) {
                $missing[] = $kind . ': кнопка ' . $index . ' без поля ' . $field;
            }
        }
    }

    foreach (pagesKindItemFieldsOf($kind) as $field) {
        $key = (string) $field['key'];
        foreach ($section['items'] as $index => $item) {
            if (!array_key_exists($key, (array) $item)) {
                $missing[] = $kind . ': строка ' . $index . ' без поля ' . $key;
            }
        }
    }

    foreach (checkSettingsFor($kind) as $key) {
        if (!array_key_exists($key, (array) $section['settings'])) {
            $missing[] = $kind . ': нет настройки ' . $key;
        }
    }
}

echo "\nСоздано блоков: " . $created . ' из ' . count($kinds) . '.';
echo ' В базе: ' . count($sections) . ".\n";

if ($failed !== [] || $missing !== []) {
    foreach (array_merge($failed, $missing) as $problem) {
        fwrite(STDERR, 'ПРОБЛЕМА: ' . $problem . "\n");
    }
    exit(1);
}

echo 'Все поля на месте. Откройте /' . $pageSlug . " и проверьте отдачу.\n";
