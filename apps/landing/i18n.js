/* Rattil landing: Arabic (written in the page) and English.
 * Every translatable node carries data-i18n (text), data-i18n-html (markup) or
 * data-i18n-alt (an image's alt) and its Arabic text, so the page reads in
 * Arabic with JavaScript off. Screenshots exist in both languages under
 * assets/shots/<lang>/<name>.jpg; each <img data-shot> follows the language. */
(function () {
  'use strict';

  var EMAIL = 'rattil@progma.tech';
  var KEY = 'rattil-lang';

  var EN = {
    'nav.features': 'Features', 'nav.how': 'How it works', 'nav.who': "Who it's for", 'nav.demo': 'Book a demo',
    'hero.eyebrow': 'For Quran academies and hifz circles',
    'hero.title': "Every student's hifz,<br>on <em>one page</em>.",
    'hero.lead': "Rattil keeps track, with the teacher, of what each student has memorised and what they review today, puts the same mushaf page in front of both during the lesson, writes mistakes into a notebook the student comes back to, and runs programs, exams and certificates. Families follow it all in the app.",
    'hero.cta': 'Book a demo', 'hero.more': 'See the features',
    'hero.p1': 'Arabic first, English too', 'hero.p2': 'One-to-one lessons and halaqat', 'hero.p3': 'Web and mobile',
    'strip.1t': '604 pages', 'strip.1': 'The hifz map, page by page',
    'strip.2t': 'New · near · far', 'strip.2': 'Every lesson in its three parts',
    'strip.3t': 'Daily review', 'strip.3': 'Spaced repetition, page by page',
    'strip.4t': 'Verifiable certificates', 'strip.4': 'Each with its own check code',
    'features.eyebrow': 'Features', 'features.title': 'Everything a halaqa needs, from the first verse to the certificate',
    'f1.title': 'The hifz map', 'f1.body': "Every page of the mushaf in the colour of how well the student holds it: solid, needs review, or not yet memorised. Teachers and families see the whole picture at a glance, juz by juz.",
    'f2.title': 'A shared mushaf in the lesson', 'f2.body': 'Teacher and student open the same page. The teacher marks the word the student got wrong or hesitated on, and it goes straight into the mistakes notebook.',
    'f3.title': 'Daily portion and review', 'f3.body': "Each student follows a plan on a ready-made program or one the academy designs: how much is new each lesson, what to revise from near and far. The daily review picks the pages that are about to slip.",
    'f4.title': 'A lesson report in a minute', 'f4.body': 'After each lesson the teacher records what was recited and the mistakes in each part, and sets the recitation homework. The family gets the report, and the plan moves on by itself.',
    'f5.title': 'Exams and certificates', 'f5.body': 'When a student reaches a milestone, Rattil suggests an exam with another teacher. The grade comes from the mistakes counted, and the certificate carries a number and a code anyone can verify.',
    'f6.title': 'Lessons, halaqat and attendance', 'f6.body': "One-to-one lessons or halaqat with set seats, on weekly times that never clash. Students join from their teacher's Zoom or Google Meet link, and attendance is recorded on its own.",
    'how.eyebrow': 'How it works', 'how.title': 'Three steps and the halaqa begins',
    'how.1t': 'Add teachers and students', 'how.1': 'With their guardians; then put each student with a teacher, or in a halaqa, on their weekly times.',
    'how.2t': 'Pick a program', 'how.2': "Juz' Amma by dictation, the whole Quran from an-Nas, the Noorani Qaida, or your own.",
    'how.3t': 'Teach and follow', 'how.3': 'The teacher listens and records; Rattil updates the map, the plan and the review; the family follows in the app.',
    'who.1t': 'For academies', 'who.1': "An office panel with students, teachers, lessons and halaqat, and each student's progress in hifz.",
    'who.2t': 'For teachers', 'who.2': "Today's lessons, each student's portion ready before they start, and a report written in a minute.",
    'who.3t': 'For students and families', 'who.3': "Today's portion and review, the mushaf and mistakes notebook, reports and certificates, on web and mobile.",
    'demo.title': 'Try Rattil with your academy', 'demo.body': "Write to us and we'll walk you through it on demo data, then set up your academy with its teachers and students.",
    'demo.cta': 'Request a demo by email',
    'nav.try': 'Try it', 'hero.try': 'Try it yourself now',
    'try.eyebrow': 'Open demo', 'try.title': 'Sign in and try Rattil yourself',
    'try.lead': 'A demo academy with made-up data: pick a role and sign in with the account under it. The password for every account: password',
    'try.1t': 'Academy office', 'try.1': 'Students, teachers, lessons, halaqat and hifz progress.',
    'try.2t': 'Teacher', 'try.2': "Today's lessons, the shared mushaf and the lesson report.",
    'try.3t': 'Parent', 'try.3': "Your child's hifz map, mistakes notebook, reports and certificates.",
    'try.open': 'Open', 'try.note': 'The data is made up and goes back to how it was every night, so try anything.',
    'nav.sandbox': 'Try it yourself', 'hero.sandbox': 'Try it yourself now',
    'sb.eyebrow': 'Your own trial academy', 'sb.title': 'Try Rattil yourself, on an academy of your own',
    'sb.lead': "Enter your email and we'll send you a whole academy with sample data: teachers, students, lessons, hifz maps and certificates. Go in with one click as the academy office, a teacher, a parent or a student.",
    'sb.open': 'Email me my trial academy',
    'sb.m.pick': 'Pick the role you want to try and go in with one click, in a new tab. This page stays as it is, so you can move between roles.',
    'sb.d.owner': "Students, teachers, lessons and halaqat, each student's hifz progress, programs, exams and certificates.",
    'sb.d.teacher': "Today's lessons and each student's portion, the shared mushaf in the lesson, the lesson report and homework.",
    'sb.d.guardian': "Your children's hifz maps, mistakes notebook, lesson reports, exams and certificates.",
    'sb.d.student': "Today's portion and daily review, the mushaf and their mistakes notebook, homework.",
    'sb.e.owner': 'Enter as the academy office', 'sb.e.teacher': 'Enter as a teacher', 'sb.e.guardian': 'Enter as a parent', 'sb.e.student': 'Enter as a student',
    'sb.m.name': 'Your name', 'sb.m.email': "Your email (we'll send the way in there)",
    'sb.m.rule': 'One trial per email. The academy works for 24 hours from when we send it, then it is deleted with all its data.',
    'sb.m.loading': 'One moment…',
    'sb.sent.title': 'Check your inbox', 'sb.sent.to': 'We sent your trial academy to',
    'sb.sent.body': "It arrives within a minute or two, with a button that opens your academy and an account for each role. If you can't find it, look in your spam folder.",
    'sb.until': 'Works until',
    'sb.r.owner': 'Academy office', 'sb.r.teacher': 'Teacher', 'sb.r.guardian': 'Parent', 'sb.r.student': 'Student',
    'sb.m.rule2': "Trial account with made-up data: nothing in it sends email or messages to anyone. The passwords are in the email you got, and the academy is deleted with all its data at the time shown above.",
    'sb.m.failed': "The trial academy couldn't be sent", 'sb.m.retry': 'Try again',
    'sb.err.network': 'Could not reach the server. Check your connection and try again.',
    'sb.err.gone': 'Your trial academy has expired and was deleted.',
    'sb.err.email': "Enter your email so we can send you the way in.",
    'sb.err.captcha': 'Complete the check above the button, then send.',
    'sb.err.used': 'This email already had its trial: each email gets one. Book a live demo and we will set it up for you.',
    'sb.err.busy': 'Too many requests in a short time. Try again a little later.',
    'sb.err.full': 'Every trial slot is taken right now. Try again a little later, or book a live demo.',
    'sb.err.demo': 'Book a live demo',
    'foot.by': 'by', 'foot.city': 'Istanbul',
    'shots.hifz-map': "A student's hifz map"
  };

  var AR = {};
  var root = document.documentElement;

  // A word in the page's current language (the script on the trial dialog reads its own through this).
  window.rattilText = function (key) { var v = (root.lang === 'en' ? EN : AR)[key]; return v == null ? AR[key] : v; };

  function nodes(attr) { return document.querySelectorAll('[' + attr + ']'); }

  // The Arabic, as written in the page, kept once so switching back restores it.
  function remember() {
    nodes('data-i18n').forEach(function (n) { AR[n.getAttribute('data-i18n')] = n.textContent; });
    nodes('data-i18n-html').forEach(function (n) { AR[n.getAttribute('data-i18n-html')] = n.innerHTML; });
    nodes('data-i18n-alt').forEach(function (n) { AR[n.getAttribute('data-i18n-alt')] = n.getAttribute('alt'); });
    AR.__title = document.title;
  }

  function apply(lang) {
    var dict = lang === 'en' ? EN : AR;
    root.lang = lang;
    root.dir = lang === 'en' ? 'ltr' : 'rtl';
    nodes('data-i18n').forEach(function (n) { var v = dict[n.getAttribute('data-i18n')]; if (v != null) n.textContent = v; });
    nodes('data-i18n-html').forEach(function (n) { var v = dict[n.getAttribute('data-i18n-html')]; if (v != null) n.innerHTML = v; });
    nodes('data-i18n-alt').forEach(function (n) { var v = dict[n.getAttribute('data-i18n-alt')]; if (v != null) n.setAttribute('alt', v); });
    document.querySelectorAll('img[data-shot]').forEach(function (img) {
      img.src = 'assets/shots/' + lang + '/' + img.getAttribute('data-shot') + '.jpg';
    });
    document.title = lang === 'en' ? 'Rattil · The platform for Quran academies' : AR.__title;
    var toggle = document.getElementById('lang-toggle');
    if (toggle) toggle.textContent = lang === 'en' ? 'العربية' : 'English';
    document.querySelectorAll('.demo-mail').forEach(function (a) {
      a.href = 'mailto:' + EMAIL + '?subject=' + encodeURIComponent(lang === 'en' ? 'Rattil demo' : 'عرض تجريبي لرتّل');
    });
    try { localStorage.setItem(KEY, lang); } catch (e) { /* private mode */ }
  }

  // The Arabic must be read before the page is turned into English, even when English was remembered.
  var start = root.lang;
  root.lang = 'ar';
  remember();
  apply(start === 'en' ? 'en' : 'ar');

  document.getElementById('lang-toggle').addEventListener('click', function () {
    apply(root.lang === 'en' ? 'ar' : 'en');
  });
  document.querySelectorAll('.demo-mail-text').forEach(function (a) { a.textContent = EMAIL; a.href = 'mailto:' + EMAIL; });
  document.getElementById('year').textContent = String(new Date().getFullYear());
})();
