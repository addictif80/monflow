/** Compilé via `npm run build:css` → public/css/app.css (remplace le CDN Tailwind). */
module.exports = {
    // Les vues de pagination du framework utilisent aussi des classes Tailwind
    content: ['./resources/views/**/*.blade.php', './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php'],
    // Classes construites dynamiquement (ex. bg-{{ $c }}-500/10 dans urssaf-report.blade.php)
    safelist: [
        { pattern: /^(bg|text)-(emerald|red|yellow|zinc)-(400|500\/10)$/ },
        // Dashboard admin : nombre de colonnes dépendant du nombre d'alertes
        { pattern: /^grid-cols-[1-5]$/, variants: ['xl'] },
    ],
    theme: { extend: {} },
    plugins: [],
};
