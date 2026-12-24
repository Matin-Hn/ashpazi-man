<?php
$pageTitle = 'درباره ما | آشپزی من';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div>
        <span class="page-kicker">درباره ما</span>
        <h1>آشنایی با وب‌سایت «آشپزی من»</h1>
        <p>معرفی هدف سایت، داستان شکل‌گیری، ارزش‌ها، شیوه انتخاب دستورها و دعوت از علاقه‌مندان به آشپزی</p>
    </div>
</section>

<section class="about-layout">
    <div class="about-cards-col">
        <article class="info-accent-card accent-brown">
            <h2>معرفی</h2>
            <p>
                «آشپزی من» فضایی برای کشف غذاهای متنوع و یادگیری پخت آن‌ها با دستورهای روشن، دسته‌بندی منظم و تصاویر کاربردی است تا هم افراد مبتدی و هم علاقه‌مندان حرفه‌ای آشپزی بتوانند با اطمینان غذاهای روزانه و مجلسی را آماده کنند.
            </p>
        </article>

        <article class="info-accent-card accent-olive">
            <h2>ماموریت</h2>
            <p>
                ساده‌تر کردن آشپزی با ارائه مواد اولیه دقیق، مراحل قابل فهم و دسته‌بندی منظم غذاها. ما بر این باوریم که اگر کاربر پیش از شروع پخت تصویر یک‌جای مواد اولیه و تصاویر گام‌به‌گام آماده‌سازی را ببیند، هیچ ابهامی در روند پخت نخواهد داشت.
            </p>
        </article>

        <article class="info-accent-card accent-amber">
            <h2>داستان شکل‌گیری و ارزش‌ها</h2>
            <p>
                وب‌سایت «آشپزی من» با هدف ایجاد یک مرجع تخصصی و فارسی برای آموزش دیداری آشپزی شکل گرفت. در این سایت علاوه‌بر دستور متنی، عکس غذای نهایی، تصویر یک‌جای مواد اولیه و تصاویر مراحل آماده‌سازی در کنار امکان ثبت نظر، لایک و امتیاز ۵ ستاره ارائه می‌شود.
            </p>
        </article>

        <article class="info-accent-card accent-brown">
            <h2>شیوه انتخاب دستورها و مشارکت کاربران</h2>
            <p>
                دستورهای پخت بر اساس محبوبیت در سفره‌های ایرانی، تنوع در ۹ گروه غذایی اصلی و سادگی اجرا انتخاب می‌شوند. شما نیز می‌توانید با ثبت امتیاز، دیدگاه، تجربه پخت و شرکت در نظرسنجی در بهتر شدن «آشپزی من» مشارکت کنید.
            </p>
            <div class="about-cta-row">
                <a href="category.php" class="btn btn-primary">مشاهده دستورهای پخت</a>
                <a href="contact.php" class="btn btn-outline-dark">ارسال پیشنهاد به ما</a>
            </div>
        </article>
    </div>

    <div class="about-image-col">
        <div class="split-media-card">
            <img src="<?= e(asset_url('assets/images/about-salad.png')) ?>" alt="سالاد تازه آووکادو و سبزیجات">
            <p class="media-caption">آموزش دیداری در کنار توضیحات دقیق و دسته‌بندی منظم ۹گانه</p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
