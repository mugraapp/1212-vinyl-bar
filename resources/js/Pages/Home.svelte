<script>
    import { Link } from '@inertiajs/svelte';
    import Site from '../Layouts/Site.svelte';
    import EventCard from '../Components/EventCard.svelte';
    import VideoEmbed from '../Components/VideoEmbed.svelte';
    import Icon from '../Components/Icon.svelte';

    let { events, latestSet, courses, bar } = $props();

    // Vinyl first: the record shop leads the grid and takes a double tile.
    const offer = [
        { icon: 'vinyl', title: 'Плочарница', text: 'Селекција плочи за купување, со станица за слушање пред да одлучиш.', wide: true },
        { icon: 'headphones', title: 'DJ школа', text: 'Часови за миксање на винил, за почетници и напредни.' },
        { icon: 'camera', title: 'Видео DJ сетови', text: 'Снимени сесии од нашиот пулт за YouTube и Instagram.' },
        { icon: 'coffee', title: 'Lavazza кафе', text: 'Професионална линија и еспресо со постојан квалитет, од пладне.' },
        { icon: 'cocktail', title: 'Коктели', text: 'Кратка, добро осмислена листа за попладне и рана вечер.' },
        { icon: 'food', title: 'Деликатеси', text: 'Сувомеснато, сирења и кашкавали, сечени на лице место и сервирани на даска.' },
        { icon: 'clothes', title: 'Македонски брендови', text: 'Kismet мерч и избор од брендовите на URMA и TRZ Collective.' },
    ];

    // The four words of the tagline, vinyl first and biggest.
    const pillars = [
        { icon: 'coffee', word: 'Coffee', text: 'Lavazza еспресо од пладне, со плоча во позадина.' },
        { icon: 'clothes', word: 'Clothes', text: 'Kismet мерч и локални брендови: URMA и TRZ Collective.' },
        { icon: 'culture', word: 'Culture', text: 'Наследството на клубот 1212: DJ школа, сетови и луѓе.' },
    ];

    const rhythm = [
        { time: '12 – 15', title: 'Плочи и кафе', text: 'Плочи на тивко, Lavazza, даска со сувомеснато. Лаптоп, состаноци.' },
        { time: '15 – 17', title: 'Школа и плочарница', text: 'Часови на пултот, digging низ сандаците, кафе за студенти.' },
        { time: '17 – 20', title: 'Сет и коктели', text: 'Вечерен DJ сет на винил, коктели и снимање за серијата.' },
    ];

    const brands = ['Kismet', 'URMA', 'TRZ Collective'];
</script>

<svelte:head>
    <title>1212 Vinyl Bar · {bar.tagline}</title>
</svelte:head>

<Site>
    <!-- Hero -->
    <section class="relative overflow-hidden">
        <div class="container-site grid items-center gap-10 py-12 md:grid-cols-[1.1fr_0.9fr] md:py-20">
            <div>
                <p class="eyebrow">Скопје · {bar.hours}</p>
                <h1 class="mt-5 text-6xl leading-[0.9] font-bold sm:text-8xl">
                    12<span class="text-amber">12</span>
                </h1>
                <p class="mt-3 font-display text-lg text-cream/90 sm:text-2xl">{bar.tagline}</p>
                <p class="mt-6 max-w-md text-base text-muted sm:text-lg">
                    Прво плочите. Сандаци за digging, станица за слушање и DJ пулт што свири цело попладне. Покрај нив добро кафе, коктели и даска со деликатеси.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="#plocarnica" class="btn-primary"><Icon name="vinyl" class="size-5" /> Плочарница</a>
                    <Link href="/nastani" class="btn-ghost">Што свири оваа недела</Link>
                    <Link href="/dj-skola" class="btn-ghost">DJ школа</Link>
                </div>
            </div>
            <div class="relative">
                <div class="absolute -inset-6 rounded-[2rem] bg-amber/10 blur-3xl"></div>
                <picture>
                    <source srcset="/images/interior.webp" type="image/webp" />
                    <img src="/images/interior.jpg" alt="Внатрешноста на 1212: шанк, ѕидови со плочи, DJ пулт и кожни фотелји" width="1086" height="1448" class="relative aspect-[4/5] w-full rounded-[1.75rem] border border-line object-cover object-[50%_45%]" />
                </picture>
            </div>
        </div>
    </section>

    <!-- Vinyl. Coffee. Clothes. Culture. -->
    <section id="plocarnica" class="container-site scroll-mt-20 py-12">
        <div class="grid gap-4 lg:grid-cols-[1.25fr_1fr]">
            <div class="card group relative overflow-hidden p-8 sm:p-10 lg:row-span-3">
                <Icon name="vinyl" spin mono class="pointer-events-none absolute -right-16 -bottom-20 size-80 text-smoke sm:size-96" />
                <div class="relative">
                    <Icon name="vinyl" spin class="size-20 text-cream" />
                    <p class="eyebrow mt-6">Прво и најважно</p>
                    <h2 class="mt-3 text-5xl font-bold sm:text-6xl">Vinyl</h2>
                    <p class="mt-5 max-w-md text-muted sm:text-lg">
                        1212 е бар за плочи. Сандаци со плочи за digging, станица за слушање пред купување, DJ пулт и сетови на винил секој ден.
                    </p>
                    <ul class="mt-6 flex flex-wrap gap-2 text-sm">
                        {#each ['Плочи за купување', 'Станица за слушање', 'DJ сетови на винил', 'DJ школа'] as tag}
                            <li class="rounded-full border border-line bg-ink/60 px-3.5 py-1.5 text-cream/90">{tag}</li>
                        {/each}
                    </ul>
                </div>
            </div>
            {#each pillars as p}
                <div class="card flex items-center gap-5 p-6">
                    <Icon name={p.icon} class="size-14 shrink-0 text-cream" />
                    <div>
                        <h3 class="text-xl font-bold">{p.word}</h3>
                        <p class="mt-1 text-sm text-muted">{p.text}</p>
                    </div>
                </div>
            {/each}
        </div>
    </section>

    <!-- Rhythm of the day -->
    <section class="container-site py-12">
        <p class="eyebrow">Ритам на денот</p>
        <h2 class="mt-3 text-3xl font-bold sm:text-4xl">Три дела од 12 до 20 часот</h2>
        <div class="mt-8 grid gap-4 md:grid-cols-3">
            {#each rhythm as part, i}
                <div class="card p-6">
                    <p class="font-display text-2xl text-glow">{part.time}</p>
                    <h3 class="mt-4 text-lg font-semibold">{part.title}</h3>
                    <p class="mt-2 text-sm text-muted">{part.text}</p>
                </div>
            {/each}
        </div>
    </section>

    <!-- Upcoming -->
    <section class="container-site py-12">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Наскоро</p>
                <h2 class="mt-3 text-3xl font-bold sm:text-4xl">На пултот</h2>
            </div>
            <Link href="/nastani" class="shrink-0 text-sm font-semibold text-amber hover:text-glow">Сите настани →</Link>
        </div>
        {#if events.length}
            <div class="mt-8 grid gap-3 md:grid-cols-3">
                {#each events as event (event.id)}
                    <EventCard {event} />
                {/each}
            </div>
        {:else}
            <p class="card mt-8 p-6 text-muted">Програмата се подготвува. Следете нè за првите сетови.</p>
        {/if}
    </section>

    <!-- Latest recorded set -->
    {#if latestSet?.youtube_id}
        <section class="container-site grid items-center gap-8 py-12 md:grid-cols-2">
            <div>
                <p class="eyebrow">Видео DJ сетови</p>
                <h2 class="mt-3 text-3xl font-bold sm:text-4xl">Последен сет од 1212</h2>
                <p class="mt-4 text-muted">
                    {latestSet.title}{latestSet.artist ? ` · ${latestSet.artist}` : ''}. Секој сет го снимаме со камери и звук директно од миксерот: локални DJ-еви, гости и ученици од школата.
                </p>
                <Link href={`/nastani/${latestSet.slug}`} class="btn-ghost mt-6">За сетот</Link>
            </div>
            <VideoEmbed id={latestSet.youtube_id} title={latestSet.title} />
        </section>
    {/if}

    <!-- Offer -->
    <section class="container-site py-12">
        <p class="eyebrow">Што нудиме</p>
        <h2 class="mt-3 text-3xl font-bold sm:text-4xl">Плочи, а околу нив сè друго</h2>
        <div class="mt-8 grid gap-px overflow-hidden rounded-2xl border border-line bg-line sm:grid-cols-2 lg:grid-cols-4">
            {#each offer as item}
                <div class="bg-coal p-6 {item.wide ? 'sm:col-span-2' : ''}">
                    <Icon name={item.icon} class="{item.wide ? 'size-14' : 'size-11'} text-cream" />
                    <h3 class="mt-4 {item.wide ? 'text-xl' : 'text-base'} font-semibold text-glow">{item.title}</h3>
                    <p class="mt-2 text-sm text-muted">{item.text}</p>
                </div>
            {/each}
        </div>
    </section>

    <!-- DJ school teaser -->
    <section class="container-site py-12">
        <div class="card relative overflow-hidden p-8 sm:p-12">
            <div class="absolute -top-24 -right-24 size-72 rounded-full border-[28px] border-smoke"></div>
            <div class="absolute -top-8 -right-8 size-40 rounded-full border-[18px] border-smoke"></div>
            <div class="relative max-w-xl">
                <p class="eyebrow">DJ школа</p>
                <h2 class="mt-3 text-3xl font-bold sm:text-4xl">Учи на винил, во вистински клупски услови</h2>
                <ul class="mt-6 space-y-2 text-muted">
                    {#each courses as course}
                        <li class="flex gap-3"><span class="mt-2 size-1.5 shrink-0 rounded-full bg-amber"></span><span><span class="text-cream">{course.name}.</span> {course.summary}</span></li>
                    {/each}
                </ul>
                <Link href="/dj-skola#prijava" class="btn-primary mt-8">Пријави се</Link>
            </div>
        </div>
    </section>

    <!-- Brands -->
    <section class="container-site py-12">
        <p class="eyebrow">Clothes</p>
        <h2 class="mt-3 text-3xl font-bold sm:text-4xl">Македонски брендови</h2>
        <p class="mt-4 max-w-2xl text-muted">Kismet со 25 години во ноќниот живот на Скопје ја носи музичката приказна. Покрај него, избор од независните брендови на URMA и TRZ Collective.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            {#each brands as brand}
                <span class="rounded-full border border-line px-5 py-2 font-display text-sm">{brand}</span>
            {/each}
        </div>
    </section>

    <!-- Tribute to the club whose name we carry -->
    <section class="container-site py-12">
        <div class="card relative overflow-hidden p-8 sm:p-12">
            <div aria-hidden="true" class="absolute -right-16 -bottom-16 size-56 rounded-full border-[24px] border-smoke"></div>
            <div class="relative max-w-2xl">
                <p class="eyebrow">Клуб 1212</p>
                <h2 class="mt-3 text-3xl font-bold sm:text-4xl">Го носиме името со почит</h2>
                <p class="mt-4 text-muted">Пред винил барот, тука беше Клуб 1212: ноќи до утрото, сетови што се памтат и луѓе што и денес се среќаваат. Клубот повеќе го нема, но името и спомените остануваат.</p>
                <Link href="/klub-1212" class="btn-ghost mt-6">Приказната на клубот</Link>
            </div>
        </div>
    </section>

    <!-- Visit -->
    <section id="poseti" class="container-site scroll-mt-20 py-12">
        <div class="grid gap-4 md:grid-cols-3">
            <div class="card p-6 md:col-span-2">
                <p class="eyebrow">Посети нè</p>
                <h2 class="mt-3 text-3xl font-bold">{bar.hours}</h2>
                <p class="mt-4 text-muted">Влезот е од терасата. Кафе и ручек на отворено од пролет до есен, коктели при зајдисонце, а плочите се слушаат и надвор.</p>
                <p class="mt-6 text-cream">{bar.address}</p>
                {#if bar.map_url}<a href={bar.map_url} target="_blank" rel="noopener" class="btn-ghost mt-4">Отвори мапа</a>{/if}
            </div>
            <div class="card flex flex-col justify-between p-6">
                <p class="font-display text-5xl leading-none text-amber">12–20</p>
                <p class="mt-6 text-sm text-muted">Пон – Нед. Без резервации за кафе, само дојди.</p>
            </div>
        </div>
    </section>
</Site>
