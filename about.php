<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'О нас';
$depth = '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-container">

    <!-- Hero -->
    <section class="page-hero">
        <h1>BidVault — онлайн-аукцион редких предметов</h1>
        <p>Участвуйте в торгах, находите уникальные лоты и завершайте сделки безопасно и прозрачно.</p>
        <?php if (!$currentUser): ?>
            <a href="auth/register.php" class="btn btn-primary btn-lg">Начать торг</a>
        <?php else: ?>
            <a href="lots/index.php" class="btn btn-primary btn-lg">Перейти к лотам</a>
        <?php endif; ?>
    </section>

    <!-- Почему BidVault -->
    <section class="section about-section-offset">
        <div class="container container-md">
            <div class="about-wrap animate-fadeUp">
                <div class="about-grid">
                    <div class="about-text">
                        <div class="about-eyebrow">Почему BidVault</div>
                        <h2>Прозрачная платформа для уверенных решений в торгах</h2>
                        <p>BidVault - это аукционная среда, где каждый лот оформлен так, чтобы участник сразу видел суть: описание, состояние, визуальные материалы и актуальную динамику цены.</p>
                        <p>Мы делаем акцент на понятных правилах и аккуратной подаче данных, чтобы вы быстрее ориентировались, принимали взвешенные решения и комфортно завершали сделку.</p>
                        <p>Независимо от того, участвуете ли вы в торгах впервые или уже ведете профессиональную работу с коллекционными позициями, платформа помогает действовать последовательно, уверенно и без лишней неопределенности на каждом шаге.</p>
                        <div class="about-points">
                            <span>Прозрачные правила</span>
                            <span>Живые аукционы</span>
                            <span>Поддержка сделки</span>
                        </div>
                    </div>
                    <div class="about-visual">
                        <div class="about-feature-panel">
                            <article class="about-feature-item">
                                <div class="about-feature-icon">🏷️</div>
                                <div class="about-feature-text">
                                    <h3>Редкие и коллекционные лоты</h3>
                                    <p>Каталог собран с фокусом на ценность и уникальность, чтобы в торгах участвовали по-настоящему интересные позиции.</p>
                                </div>
                            </article>
                            <article class="about-feature-item">
                                <div class="about-feature-icon">⚡</div>
                                <div class="about-feature-text">
                                    <h3>Торги в реальном времени</h3>
                                    <p>Ставки обновляются оперативно, поэтому вы быстро ориентируетесь в динамике цены и принимаете решение без задержек.</p>
                                </div>
                            </article>
                            <article class="about-feature-item">
                                <div class="about-feature-icon">🔍</div>
                                <div class="about-feature-text">
                                    <h3>Открытая история и прозрачные правила</h3>
                                    <p>Данные по шагам торгов, победителю и итоговой стоимости отображаются ясно, без скрытых условий и неоднозначных формулировок.</p>
                                </div>
                            </article>
                            <article class="about-feature-item">
                                <div class="about-feature-icon">🤝</div>
                                <div class="about-feature-text">
                                    <h3>Поддержка до передачи лота</h3>
                                    <p>После завершения аукциона команда сопровождает сделку, чтобы обе стороны прошли финальный этап спокойно и безопасно.</p>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Основные преимущества -->
    <section class="section section-dark">
        <div class="container">
            <div class="section-header">
                <h2>Основные преимущества</h2>
                <p>Платформа построена так, чтобы каждый этап аукциона оставался прозрачным, логичным и комфортным: от первой ставки до передачи лота.</p>
            </div>
            <div class="numbers-grid">
                <div class="number-card animate-fadeUp">
                    <span class="number-big">Точно</span>
                    <span class="number-label">Вы в любой момент видите, как развивается аукцион: кто поставил, когда обновилась цена и какой шаг нужен для следующей ставки.</span>
                </div>
                <div class="number-card animate-fadeUp" style="animation-delay:.1s">
                    <span class="number-big">Честно</span>
                    <span class="number-label">Все ключевые данные по ставкам и итогам доступны без скрытых условий, чтобы победитель определялся только по правилам торгов.</span>
                </div>
                <div class="number-card animate-fadeUp" style="animation-delay:.2s">
                    <span class="number-big">Просто</span>
                    <span class="number-label">Интерфейс объясняет ход торгов понятным языком, поэтому даже новичок быстро разбирается в шагах, статусах и сроках.</span>
                </div>
                <div class="number-card animate-fadeUp" style="animation-delay:.3s">
                    <span class="number-big">Надёжно</span>
                    <span class="number-label">Мы сопровождаем сделку до самого завершения: от подтверждения победы до передачи лота и закрытия всех вопросов между сторонами.</span>
                </div>
                <div class="number-card animate-fadeUp" style="animation-delay:.4s">
                    <span class="number-big">Оперативно</span>
                    <span class="number-label">Уведомления приходят без задержек, поэтому вы не упускаете важные изменения по лотам, ставкам и финальному времени торгов.</span>
                </div>
                <div class="number-card animate-fadeUp" style="animation-delay:.5s">
                    <span class="number-big">Убедительно</span>
                    <span class="number-label">Подробные описания и материалы по лотам помогают принимать взвешенные решения и участвовать в торгах с уверенностью.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Как это работает -->
    <section class="section" id="how">
        <div class="container">
            <div class="section-header">
                <h2>Как проходят торги</h2>
                <p>Пять шагов от просмотра лота до получения товара.</p>
            </div>
            <div class="how-timeline">
                <div class="timeline-step animate-fadeUp">
                    <div class="tl-icon">🧾</div>
                    <div class="tl-content">
                        <h3>01. Найдите лот</h3>
                        <p>Выбирайте из коллекционных категорий, фильтруйте по цене и состоянию.</p>
                    </div>
                </div>
                <div class="timeline-step animate-fadeUp" style="animation-delay:.1s">
                    <div class="tl-icon">📈</div>
                    <div class="tl-content">
                        <h3>02. Ставьте</h3>
                        <p>Оставляйте актуальные ставки и повышайте шансы на победу.</p>
                    </div>
                </div>
                <div class="timeline-step animate-fadeUp" style="animation-delay:.2s">
                    <div class="tl-icon">🔔</div>
                    <div class="tl-content">
                        <h3>03. Следите</h3>
                        <p>Смотрите обновления и получайте уведомления о новых ставках.</p>
                    </div>
                </div>
                <div class="timeline-step animate-fadeUp" style="animation-delay:.3s">
                    <div class="tl-icon">🏆</div>
                    <div class="tl-content">
                        <h3>04. Побеждайте</h3>
                        <p>Последняя максимальная ставка выигрывает аукцион.</p>
                    </div>
                </div>
                <div class="timeline-step animate-fadeUp" style="animation-delay:.4s">
                    <div class="tl-icon">🚚</div>
                    <div class="tl-content">
                        <h3>05. Получайте</h3>
                        <p>Согласуйте передачу и подтвердите получение имущества.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Для кого -->
    <section class="section section-dark">
        <div class="container">
            <div class="section-header">
                <h2>Кому подходит</h2>
                <p>BidVault одинаково полезен для разных ролей: здесь каждый получает удобные инструменты, честные правила и понятную механику торгов.</p>
            </div>
            <div class="numbers-grid">
                <div class="number-card animate-fadeUp">
                    <span class="number-big">Коллекционерам</span>
                    <span class="number-label">Уникальные позиции, внятная история ставок и спокойный ритм участия, где легко отслеживать интересные экземпляры и действовать вовремя.</span>
                </div>
                <div class="number-card animate-fadeUp" style="animation-delay:.1s">
                    <span class="number-big">Продавцам</span>
                    <span class="number-label">Удобное размещение лота, доступ к целевой аудитории и прозрачная динамика торгов, которая помогает получить честную рыночную цену.</span>
                </div>
                <div class="number-card animate-fadeUp" style="animation-delay:.2s">
                    <span class="number-big">Покупателям</span>
                    <span class="number-label">Чёткий просмотр карточек, понятные условия и честная игра без лишнего шума, чтобы сосредоточиться на выборе и выгодной ставке.</span>
                </div>
                <div class="number-card animate-fadeUp" style="animation-delay:.3s">
                    <span class="number-big">Оценщикам</span>
                    <span class="number-label">Удобный обзор предложений и динамики цены, чтобы оперативно отмечать интересные лоты и наблюдать за рыночными тенденциями.</span>
                </div>
                <div class="number-card animate-fadeUp" style="animation-delay:.4s">
                    <span class="number-big">Дилерам</span>
                    <span class="number-label">Быстрый мониторинг ликвидных позиций, гибкое участие в торгах и прозрачная конкуренция за действительно сильные лоты.</span>
                </div>
                <div class="number-card animate-fadeUp" style="animation-delay:.5s">
                    <span class="number-big">Инвесторам</span>
                    <span class="number-label">Структурированная информация по лотам и истории ставок для оценки потенциала покупки и взвешенных долгосрочных решений.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Контакты -->
    <section class="section">
        <div class="container contact-showcase">
            <div class="section-header">
                <h2>Контакты</h2>
                <p>Мы на связи на каждом этапе: от первого вопроса по лоту до финальной передачи после аукциона. Ответим подробно и по делу.</p>
            </div>
            <div class="contacts-grid">
                <div class="contact-card animate-fadeUp">
                    <div class="contact-icon">📧</div>
                    <h3>Email</h3>
                    <p>support@bidvault.ru</p>
                    <p class="contact-meta">Пишите по любым вопросам: регистрация, публикация лотов, правила торгов и восстановление доступа.</p>
                </div>
                <div class="contact-card animate-fadeUp" style="animation-delay:.1s">
                    <div class="contact-icon">🛠️</div>
                    <h3>Помощь по торгам</h3>
                    <p>Подскажем, как корректно участвовать в аукционе, когда повышать ставку и как не пропустить важные этапы.</p>
                    <p class="contact-meta">Подходит и новичкам, и опытным участникам, которым нужна точная консультация по процессу.</p>
                </div>
                <div class="contact-card animate-fadeUp" style="animation-delay:.2s">
                    <div class="contact-icon">🚚</div>
                    <h3>Сопровождение</h3>
                    <p>Сопровождаем передачу после победы: доставка, самовывоз, подтверждение получения и закрытие сделки.</p>
                    <p class="contact-meta">Наша цель - чтобы после завершения торгов у обеих сторон оставалась прозрачная и безопасная коммуникация.</p>
                </div>
            </div>
        </div>
    </section>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
