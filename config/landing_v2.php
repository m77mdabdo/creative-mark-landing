<?php

/*
 | Content for the redesigned page.
 |
 | reviews: client reviews from the previous system, shown four at a time (rotating) in the "why us" section.
 | past_bookings: earlier clients shown in the booking notifications, by name, city and request only.
 |   They carry no time: a fixed "3 minutes ago" would be wrong every day after it was written.
 |   New bookings come from the database with their real time (LandingController::activity).
 */
return [
    'reviews' => [
        ['name' => 'محمد العتيبي', 'city' => 'الرياض', 'text' => 'كانت تجربتنا ممتازة، الفريق ساعدنا في فهم خطوات تأسيس الشركة والإجراءات المطلوبة، وكان التواصل مستمرًا لحد ما خلصنا الإجراءات.'],
        ['name' => 'أحمد القحطاني', 'city' => 'جدة', 'text' => 'من البداية كان كل شيء واضح، شرحوا لنا المتطلبات والتكاليف والخطوات بدون تعقيد. تجربة احترافية تستحق التقدير.'],
        ['name' => 'عبدالله الشهري', 'city' => 'الدمام', 'text' => 'أكثر شيء أعجبني هو سرعة الرد والمتابعة المستمرة. ما احتجنا نتابع كل خطوة بنفسنا، وكان فيه اهتمام بالتفاصيل.'],
        ['name' => 'خالد الحربي', 'city' => 'الرياض', 'text' => 'كنت أبحث عن جهة تساعدني في دخول السوق السعودي وتأسيس شركتي، ووجدت أن تنظيم العمل ووضوح الإجراءات من أهم نقاط القوة.'],
        ['name' => 'سلمان الدوسري', 'city' => 'الخبر', 'text' => 'التعامل كان راقيًا ومنظمًا، وكل استفسار كان له رد واضح. أشكر الفريق على احترافيتهم واهتمامهم.'],
        ['name' => 'يوسف المطيري', 'city' => 'مكة المكرمة', 'text' => 'ساعدونا في فهم الخيارات المتاحة لتأسيس الشركة واختيار المسار المناسب لطبيعة النشاط. تجربة جيدة جدًا.'],
        ['name' => 'إبراهيم الغامدي', 'city' => 'جدة', 'text' => 'خدمة مميزة من حيث التواصل والاهتمام بالتفاصيل. كنت محتاج جهة تفهمني الإجراءات وتساعدني أمشي بشكل صحيح.'],
        ['name' => 'ناصر الزهراني', 'city' => 'الرياض', 'text' => 'التجربة كانت منظمة من أول استشارة، وكل مرحلة كانت واضحة بالنسبة لنا. شكرًا للفريق على المتابعة.'],
        ['name' => 'ماجد السبيعي', 'city' => 'الدمام', 'text' => 'اللي يميز التعامل معهم إنهم ما يكتفوش بالإجابة على الأسئلة، لكن يشرحوا لك الصورة كاملة قبل اتخاذ أي خطوة.'],
        ['name' => 'تركي العنزي', 'city' => 'الرياض', 'text' => 'احترافية في التعامل وسرعة في التواصل، خصوصًا في توضيح المستندات والمتطلبات اللازمة لبدء إجراءات التأسيس.'],
        ['name' => 'فهد الشمري', 'city' => 'تبوك', 'text' => 'كنت محتاج مساعدة في ترتيب إجراءات تأسيس مشروعي، والتعامل كان مريحًا وواضحًا من البداية.'],
        ['name' => 'عمر الحسن', 'city' => 'الرياض', 'text' => 'فريق متعاون ويهتم بالتفاصيل. حصلت على إجابات واضحة بخصوص الإجراءات والمتطلبات، وهذا ساعدني كثيرًا.'],
        ['name' => 'محمد منصور', 'city' => 'جدة', 'text' => 'تجربة جيدة جدًا، خصوصًا في تنظيم خطوات العمل وتوضيح المسؤوليات والمتطلبات في كل مرحلة.'],
        ['name' => 'عبدالرحمن السالم', 'city' => 'الخبر', 'text' => 'أقدّر جدًا الشفافية في شرح الإجراءات والتكاليف، والتواصل المستمر كان نقطة إيجابية في التجربة.'],
        ['name' => 'راشد المالكي', 'city' => 'المدينة المنورة', 'text' => 'وجدت اهتمامًا حقيقيًا بفهم طبيعة النشاط قبل البدء، وهذا أعطاني صورة أوضح عن خطوات تأسيس الشركة.'],
        ['name' => 'زياد العمري', 'city' => 'الرياض', 'text' => 'التعامل احترافي والفريق متعاون، وكل خطوة كانت موضحة بشكل جيد. أتمنى لهم المزيد من النجاح.'],
        ['name' => 'علي الشمري', 'city' => 'جدة', 'text' => 'من الجهات التي تهتم بتجربة العميل وتحرص على توضيح التفاصيل بدلًا من ترك الأمور غير واضحة.'],
        ['name' => 'بدر السعد', 'city' => 'الدمام', 'text' => 'خدمة منظمة وفريق عنده معرفة بالإجراءات، ساعدونا في ترتيب المتطلبات وفهم الخطوات القادمة.'],
        ['name' => 'رامي الخطيب', 'city' => 'الرياض', 'text' => 'كانت تجربة التعامل إيجابية، خصوصًا في سرعة التواصل وتقديم المعلومات التي نحتاجها لاتخاذ قراراتنا.'],
        ['name' => 'سامر عبدالله', 'city' => 'جدة', 'text' => 'أشكر الفريق على حسن التعامل والاهتمام، وجود جهة تساعدك في فهم إجراءات تأسيس شركتك يوفر عليك الكثير من الحيرة.'],
    ],

    // The same reviews in English (translated from the clients' Arabic; the page says so under them).
    'reviews_en' => [
        ['name' => 'Mohammed Al-Otaibi', 'city' => 'Riyadh', 'text' => 'Our experience was excellent. The team helped us understand the company set-up steps and the procedures required, and stayed in touch until everything was done.'],
        ['name' => 'Ahmed Al-Qahtani', 'city' => 'Jeddah', 'text' => 'Everything was clear from the start. They explained the requirements, the costs and the steps without any complication. A professional experience that deserves credit.'],
        ['name' => 'Abdullah Al-Shehri', 'city' => 'Dammam', 'text' => 'What I liked most was the quick replies and constant follow-up. We never had to chase each step ourselves, and they paid attention to detail.'],
        ['name' => 'Khalid Al-Harbi', 'city' => 'Riyadh', 'text' => 'I was looking for someone to help me enter the Saudi market and set up my company, and found that organised work and clear procedures are their strongest points.'],
        ['name' => 'Salman Al-Dosari', 'city' => 'Khobar', 'text' => 'Dealing with them was refined and organised, and every question got a clear answer. Thanks to the team for their professionalism and care.'],
        ['name' => 'Yousef Al-Mutairi', 'city' => 'Makkah', 'text' => 'They helped us understand the options for setting up the company and choose the right path for our kind of business. A very good experience.'],
        ['name' => 'Ibrahim Al-Ghamdi', 'city' => 'Jeddah', 'text' => 'Outstanding service in communication and attention to detail. I needed someone to explain the procedures and help me move the right way.'],
        ['name' => 'Nasser Al-Zahrani', 'city' => 'Riyadh', 'text' => 'The experience was organised from the first consultation, and every stage was clear to us. Thank you to the team for the follow-up.'],
        ['name' => 'Majed Al-Subaie', 'city' => 'Dammam', 'text' => 'What sets them apart is that they don’t just answer your questions; they explain the whole picture before you take any step.'],
        ['name' => 'Turki Al-Anazi', 'city' => 'Riyadh', 'text' => 'Professional and quick to communicate, especially in explaining the documents and requirements needed to start the set-up.'],
        ['name' => 'Fahad Al-Shammari', 'city' => 'Tabuk', 'text' => 'I needed help organising the set-up of my business, and working with them was easy and clear from the start.'],
        ['name' => 'Omar Al-Hassan', 'city' => 'Riyadh', 'text' => 'A cooperative team that cares about detail. I got clear answers about the procedures and requirements, and that helped me a lot.'],
        ['name' => 'Mohammed Mansour', 'city' => 'Jeddah', 'text' => 'A very good experience, especially in how they organised the work and made the responsibilities and requirements of each stage clear.'],
        ['name' => 'Abdulrahman Al-Salem', 'city' => 'Khobar', 'text' => 'I really appreciate how transparently they explained the procedures and costs, and the constant contact was a big plus.'],
        ['name' => 'Rashed Al-Malki', 'city' => 'Madinah', 'text' => 'I found real interest in understanding the nature of the business before starting, which gave me a clearer picture of the set-up steps.'],
        ['name' => 'Ziyad Al-Omari', 'city' => 'Riyadh', 'text' => 'Professional dealings and a cooperative team, and every step was well explained. I wish them more success.'],
        ['name' => 'Ali Al-Shammari', 'city' => 'Jeddah', 'text' => 'One of the firms that cares about the client’s experience and makes sure the details are explained instead of leaving things unclear.'],
        ['name' => 'Badr Al-Saad', 'city' => 'Dammam', 'text' => 'An organised service and a team that knows the procedures. They helped us arrange the requirements and understand the next steps.'],
        ['name' => 'Rami Al-Khatib', 'city' => 'Riyadh', 'text' => 'Working with them was positive, especially how quickly they communicated and gave us the information we needed to make our decisions.'],
        ['name' => 'Samer Abdullah', 'city' => 'Jeddah', 'text' => 'Thanks to the team for their good manners and care. Having someone help you understand the set-up procedures saves you a lot of confusion.'],
    ],

    'past_bookings' => [
        ['name' => 'أحمد سمير', 'city' => 'الرياض', 'did' => 'حجز استشارة تأسيس شركة'],
        ['name' => 'محمد العتيبي', 'city' => 'جدة', 'did' => 'طلب تأسيس شركة جديدة'],
        ['name' => 'خالد القحطاني', 'city' => 'الدمام', 'did' => 'حجز استشارة مجانية'],
        ['name' => 'عبدالله الحربي', 'city' => 'الرياض', 'did' => 'طلب التواصل مع مستشار تأسيس'],
        ['name' => 'عمر منصور', 'city' => 'مكة المكرمة', 'did' => 'حجز استشارة لبدء مشروعه'],
        ['name' => 'سلمان الدوسري', 'city' => 'الخبر', 'did' => 'طلب خدمة تأسيس شركة'],
        ['name' => 'يوسف أحمد', 'city' => 'الرياض', 'did' => 'حجز موعد لمناقشة تأسيس شركته'],
        ['name' => 'فهد الشهري', 'city' => 'جدة', 'did' => 'طلب استشارة حول إجراءات التأسيس'],
        ['name' => 'إبراهيم الغامدي', 'city' => 'الطائف', 'did' => 'حجز استشارة تأسيس أعمال'],
        ['name' => 'ماجد السبيعي', 'city' => 'الرياض', 'did' => 'طلب بدء إجراءات تأسيس شركة'],
        ['name' => 'ناصر الزهراني', 'city' => 'المدينة المنورة', 'did' => 'حجز استشارة استثمار وتأسيس'],
        ['name' => 'تركي العنزي', 'city' => 'الدمام', 'did' => 'طلب التواصل بخصوص تأسيس شركة'],
        ['name' => 'بدر المطيري', 'city' => 'الرياض', 'did' => 'حجز استشارة لتأسيس مشروع جديد'],
        ['name' => 'زياد العمري', 'city' => 'جدة', 'did' => 'طلب خدمة تأسيس الشركات'],
        ['name' => 'علي الشمري', 'city' => 'الخبر', 'did' => 'حجز استشارة مع فريق التأسيس'],
        ['name' => 'رامي الخطيب', 'city' => 'الرياض', 'did' => 'طلب استشارة لدخول السوق السعودي'],
        ['name' => 'عبدالرحمن السالم', 'city' => 'جدة', 'did' => 'حجز موعد لمناقشة متطلبات الشركة'],
        ['name' => 'سامر عبدالله', 'city' => 'الدمام', 'did' => 'طلب تأسيس شركة في السعودية'],
        ['name' => 'راشد المالكي', 'city' => 'الرياض', 'did' => 'حجز استشارة أعمال'],
        ['name' => 'محمد خالد', 'city' => 'مكة المكرمة', 'did' => 'طلب استشارة تأسيس شركة'],
    ],

    'past_bookings_en' => [
        ['name' => 'Ahmed Samir', 'city' => 'Riyadh', 'did' => 'booked a company set-up consultation'],
        ['name' => 'Mohammed Al-Otaibi', 'city' => 'Jeddah', 'did' => 'requested a new company set-up'],
        ['name' => 'Khalid Al-Qahtani', 'city' => 'Dammam', 'did' => 'booked a free consultation'],
        ['name' => 'Abdullah Al-Harbi', 'city' => 'Riyadh', 'did' => 'asked to speak to a set-up consultant'],
        ['name' => 'Omar Mansour', 'city' => 'Makkah', 'did' => 'booked a consultation to start his business'],
        ['name' => 'Salman Al-Dosari', 'city' => 'Khobar', 'did' => 'requested the company set-up service'],
        ['name' => 'Yousef Ahmed', 'city' => 'Riyadh', 'did' => 'booked a meeting to discuss setting up his company'],
        ['name' => 'Fahad Al-Shehri', 'city' => 'Jeddah', 'did' => 'asked for advice on the set-up procedures'],
        ['name' => 'Ibrahim Al-Ghamdi', 'city' => 'Taif', 'did' => 'booked a business set-up consultation'],
        ['name' => 'Majed Al-Subaie', 'city' => 'Riyadh', 'did' => 'asked to start the company set-up'],
        ['name' => 'Nasser Al-Zahrani', 'city' => 'Madinah', 'did' => 'booked an investment and set-up consultation'],
        ['name' => 'Turki Al-Anazi', 'city' => 'Dammam', 'did' => 'got in touch about setting up a company'],
        ['name' => 'Badr Al-Mutairi', 'city' => 'Riyadh', 'did' => 'booked a consultation for a new business'],
        ['name' => 'Ziyad Al-Omari', 'city' => 'Jeddah', 'did' => 'requested the company set-up service'],
        ['name' => 'Ali Al-Shammari', 'city' => 'Khobar', 'did' => 'booked a consultation with the set-up team'],
        ['name' => 'Rami Al-Khatib', 'city' => 'Riyadh', 'did' => 'asked for advice on entering the Saudi market'],
        ['name' => 'Abdulrahman Al-Salem', 'city' => 'Jeddah', 'did' => 'booked a meeting about the company requirements'],
        ['name' => 'Samer Abdullah', 'city' => 'Dammam', 'did' => 'requested a company set-up in Saudi Arabia'],
        ['name' => 'Rashed Al-Malki', 'city' => 'Riyadh', 'did' => 'booked a business consultation'],
        ['name' => 'Mohammed Khaled', 'city' => 'Makkah', 'did' => 'asked for a company set-up consultation'],
    ],
];
