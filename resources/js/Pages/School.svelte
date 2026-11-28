<script>
    import { useForm } from '@inertiajs/svelte';
    import Site from '../Layouts/Site.svelte';
    import { price } from '../lib/format.js';

    let { courses, levels } = $props();

    const form = useForm({
        course_id: courses[0]?.id ?? '',
        name: '',
        email: '',
        phone: '',
        level: 'beginner',
        message: '',
        website: '',
    });

    let sent = $state(false);

    function choose(id) {
        form.course_id = id;
        document.getElementById('prijava')?.scrollIntoView({ behavior: 'smooth' });
    }

    function submit(e) {
        e.preventDefault();
        form.post('/dj-skola/prijava', {
            preserveScroll: true,
            onSuccess: () => {
                sent = true;
                form.reset('name', 'email', 'phone', 'message');
            },
        });
    }

    const steps = [
        ['Грамофон и миксер', 'Како се поставува плоча, игла, гејн и EQ.'],
        ['Beatmatching на уво', 'Бројање тактови и спојување на две плочи без екран.'],
        ['Транзиции и селекција', 'Градење сет што има приказна, не само миксови.'],
        ['Завршен сет', 'Секој ученик снима свој сет за серијата на 1212.'],
    ];
</script>

<svelte:head><title>DJ школа · 1212 Vinyl Bar</title></svelte:head>

<Site>
    <section class="container-site pt-12 pb-6">
        <p class="eyebrow">DJ школа</p>
        <h1 class="mt-3 max-w-3xl text-4xl font-bold sm:text-5xl">Учење на винил, во вистински клупски услови</h1>
        <p class="mt-5 max-w-2xl text-lg text-muted">Часовите се на нашиот пулт, со грамофони и разглас од клубот. Малите групи значат повеќе време на плочите, а не во гледање.</p>
    </section>

    <section class="container-site py-8">
        <div class="grid gap-4 md:grid-cols-3">
            {#each courses as course (course.id)}
                <div class="card flex flex-col p-6">
                    <p class="eyebrow">{course.format_label}</p>
                    <h2 class="mt-3 text-xl font-bold">{course.name}</h2>
                    {#if course.summary}<p class="mt-3 text-sm text-cream/90">{course.summary}</p>{/if}
                    {#if course.description}<p class="mt-3 text-sm text-muted">{course.description}</p>{/if}
                    <dl class="mt-5 space-y-1 text-sm">
                        {#if course.duration}<div class="flex justify-between gap-4"><dt class="text-muted">Траење</dt><dd>{course.duration}</dd></div>{/if}
                        {#if course.max_students}<div class="flex justify-between gap-4"><dt class="text-muted">Група</dt><dd>до {course.max_students}</dd></div>{/if}
                    </dl>
                    <div class="mt-auto flex items-center justify-between gap-4 pt-6">
                        <span class="font-display text-glow">{price(course)}</span>
                        <button class="btn-ghost" onclick={() => choose(course.id)}>Пријави се</button>
                    </div>
                </div>
            {/each}
        </div>
    </section>

    <section class="container-site py-12">
        <h2 class="text-2xl font-bold sm:text-3xl">Што учиш на почетниот курс</h2>
        <ol class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {#each steps as [title, text], i}
                <li class="card p-5">
                    <span class="font-display text-3xl text-amber/70">0{i + 1}</span>
                    <h3 class="mt-3 font-semibold">{title}</h3>
                    <p class="mt-1 text-sm text-muted">{text}</p>
                </li>
            {/each}
        </ol>
    </section>

    <section id="prijava" class="container-site scroll-mt-20 py-12">
        <div class="card grid gap-10 p-6 sm:p-10 md:grid-cols-[1fr_1.3fr]">
            <div>
                <p class="eyebrow">Пријава</p>
                <h2 class="mt-3 text-3xl font-bold">Резервирај место</h2>
                <p class="mt-4 text-muted">Пополни ја формата и ќе те контактираме за термини и цена. Пријавата не те обврзува на ништо.</p>
            </div>

            {#if sent}
                <div class="rounded-2xl border border-amber/40 bg-ink p-8" role="status">
                    <p class="font-display text-2xl text-glow">Благодариме!</p>
                    <p class="mt-3 text-muted">Ја примивме пријавата. Ќе ти се јавиме во наредните денови.</p>
                    <button class="btn-ghost mt-6" onclick={() => (sent = false)}>Нова пријава</button>
                </div>
            {:else}
                <form onsubmit={submit} class="grid gap-4 sm:grid-cols-2" novalidate>
                    <div class="sm:col-span-2">
                        <label class="label" for="course">Програма</label>
                        <select id="course" class="field" bind:value={form.course_id}>
                            {#each courses as c}<option value={c.id}>{c.name}</option>{/each}
                        </select>
                        {#if form.errors.course_id}<p class="error">{form.errors.course_id}</p>{/if}
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label" for="name">Име и презиме</label>
                        <input id="name" class="field" autocomplete="name" bind:value={form.name} />
                        {#if form.errors.name}<p class="error">{form.errors.name}</p>{/if}
                    </div>
                    <div>
                        <label class="label" for="email">Е-пошта</label>
                        <input id="email" type="email" class="field" autocomplete="email" bind:value={form.email} />
                        {#if form.errors.email}<p class="error">{form.errors.email}</p>{/if}
                    </div>
                    <div>
                        <label class="label" for="phone">Телефон <span class="text-muted/60">(по избор)</span></label>
                        <input id="phone" type="tel" class="field" autocomplete="tel" bind:value={form.phone} />
                        {#if form.errors.phone}<p class="error">{form.errors.phone}</p>{/if}
                    </div>
                    <fieldset class="sm:col-span-2">
                        <legend class="label">Искуство</legend>
                        <div class="flex flex-wrap gap-2">
                            {#each Object.entries(levels) as [value, label]}
                                <label class="cursor-pointer rounded-full border px-4 py-2 text-sm transition {form.level === value ? 'border-amber bg-amber/10 text-glow' : 'border-line text-muted hover:border-muted'}">
                                    <input type="radio" class="sr-only" name="level" {value} bind:group={form.level} />{label}
                                </label>
                            {/each}
                        </div>
                    </fieldset>
                    <div class="sm:col-span-2">
                        <label class="label" for="message">Порака <span class="text-muted/60">(по избор)</span></label>
                        <textarea id="message" rows="3" class="field" placeholder="Кои термини ти одговараат, каква музика пушташ..." bind:value={form.message}></textarea>
                        {#if form.errors.message}<p class="error">{form.errors.message}</p>{/if}
                    </div>
                    <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" bind:value={form.website} />
                    <div class="sm:col-span-2">
                        <button type="submit" class="btn-primary w-full sm:w-auto" disabled={form.processing}>
                            {form.processing ? 'Се праќа…' : 'Испрати пријава'}
                        </button>
                    </div>
                </form>
            {/if}
        </div>
    </section>
</Site>
