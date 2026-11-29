<script>
    import { Link } from '@inertiajs/svelte';
    import Site from '../Layouts/Site.svelte';

    const KLUB_INSTAGRAM = 'https://www.instagram.com/klub1212/';

    const carried = [
        { title: 'Името', text: 'Не го смисливме ние. 1212 е име што Скопје веќе го знае, и го носиме со должно почитување.' },
        { title: 'Пултот', text: 'Музиката и понатаму е во центарот. Плочите се вртат секој ден, а DJ сетовите остануваат дел од секоја вечер.' },
        { title: 'Луѓето', text: 'DJ-евите, шанкерите и гостите што ги исполнуваа ноќите се добредојдени тука, сега и под дневна светлина.' },
    ];
</script>

<svelte:head>
    <title>Клуб 1212 · Почит · 1212 Vinyl Bar</title>
    <meta name="description" content="1212 Vinyl Bar го носи името на Клуб 1212. Почит кон клубот, луѓето и ноќите што ги паметиме." />
</svelte:head>

<Site>
    <section class="relative overflow-hidden">
        <!-- Two records, one for each "12" -->
        <div aria-hidden="true" class="pointer-events-none absolute -top-32 -right-40 hidden size-[34rem] rounded-full border-[44px] border-smoke md:block"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -top-4 right-4 hidden size-64 rounded-full border-[28px] border-smoke/70 md:block"></div>

        <div class="container-site relative py-16 md:py-24">
            <p class="eyebrow">Почит</p>
            <h1 class="mt-5 text-5xl leading-[0.95] font-bold sm:text-7xl">
                Клуб 12<span class="text-amber">12</span>
            </h1>
            <p class="mt-6 max-w-xl font-display text-lg text-cream/90 sm:text-2xl">
                Пред да бидеме винил бар, тука беше клуб.
            </p>
            <div class="mt-8 max-w-2xl space-y-4 text-base text-muted sm:text-lg">
                <p>
                    Клуб 1212 беше место за танц, за долги ноќи и за музика гласно до утрото. Тука многумина го слушнаа првиот вистински сет, ги запознаа луѓето со кои и денес излегуваат, и ги дочекаа новите години под истата диско топка.
                </p>
                <p>
                    Просторот повеќе не може да работи како ноќен клуб. Вратите на клубот се затворија, но спомените останаа, а со нив и името. Затоа ова место се вика 1212.
                </p>
            </div>
        </div>
    </section>

    <section class="container-site py-12">
        <p class="eyebrow">Што носиме понатаму</p>
        <h2 class="mt-3 text-3xl font-bold sm:text-4xl">Нова смена, исто име</h2>
        <div class="mt-8 grid gap-4 md:grid-cols-3">
            {#each carried as item}
                <div class="card p-6">
                    <h3 class="text-lg font-semibold text-glow">{item.title}</h3>
                    <p class="mt-2 text-sm text-muted">{item.text}</p>
                </div>
            {/each}
        </div>
    </section>

    <section class="container-site py-12">
        <figure class="card relative overflow-hidden p-8 sm:p-12">
            <div aria-hidden="true" class="absolute -bottom-20 -left-20 size-64 rounded-full border-[24px] border-smoke"></div>
            <blockquote class="relative max-w-3xl font-display text-2xl leading-snug text-cream sm:text-4xl">
                „Се гледаме наскоро.“
            </blockquote>
            <figcaption class="relative mt-6 max-w-2xl text-muted">
                Последната порака на клубот до своите гости. Ние сме тоа наскоро: од 12 до 20 часот, со кафе, винил и истото име над вратата.
            </figcaption>
        </figure>
    </section>

    <section class="container-site py-12">
        <div class="grid gap-4 md:grid-cols-3">
            <div class="card p-6 md:col-span-2">
                <p class="eyebrow">Сеќавања</p>
                <h2 class="mt-3 text-3xl font-bold">Беше таму?</h2>
                <p class="mt-4 text-muted">
                    Ако имаш фотографија, флаер или приказна од Клуб 1212, донеси ја или испрати ни ја. Сакаме дел од тие ноќи да имаат свое место на ѕидот во барот.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href={KLUB_INSTAGRAM} target="_blank" rel="noopener" class="btn-ghost">Клуб 1212 на Instagram</a>
                    <Link href="/#poseti" class="btn-ghost">Посети нè</Link>
                </div>
            </div>
            <div class="card flex flex-col justify-between p-6">
                <p class="font-display text-5xl leading-none text-amber">1212</p>
                <p class="mt-6 text-sm text-muted">Од ноќен клуб до дневен бар. Благодарност до сите што го направија ова име.</p>
            </div>
        </div>
    </section>
</Site>
