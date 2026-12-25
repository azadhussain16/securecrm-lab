// SECURITY LAB (SCL-INJ-05, SCL-DEP-01): Help Center deep links.
// Uses the outdated jquery-legacy package and writes location.hash into the
// DOM without encoding. Only loaded by the vulnerable-mode Help Center page.
import $legacy from 'jquery-legacy';

function showArticleFromHash() {
    const fragment = decodeURIComponent(window.location.hash.slice(1));
    if (!fragment) {
        return;
    }

    $legacy('#help-current').html('Viewing article: <strong>' + fragment + '</strong>');

    const target = document.getElementById('body-' + fragment);
    if (target && window.bootstrap) {
        window.bootstrap.Collapse.getOrCreateInstance(target).show();
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

$legacy(window).on('hashchange', showArticleFromHash);
$legacy(showArticleFromHash);
