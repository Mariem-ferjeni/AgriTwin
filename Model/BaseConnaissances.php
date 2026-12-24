<?php
// Base de connaissances de Grigori, l'assistant d'AgriTwin (français et arabe).
// Chaque thème contient :
//   - mots        : mots-clés qui déclenchent le thème (français, arabe, sans accents)
//   - fr / ar     : la réponse dans chaque langue
//   - liens       : pages utiles selon le rôle (chemins à partir du dossier View/)
//   - suggestions : questions proposées ensuite
//   - compte      : true si l'action demande d'être connecté en agriculteur
// Les réponses sont fixes. Seules les questions « combien… ? » utilisent la base, en lecture seule (voir DONNEES).
class BaseConnaissances
{
    public const THEMES = [
        'salutation' => [
            'mots' => ['bonjour', 'salut', 'bonsoir', 'hello', 'coucou', 'salam', 'مرحبا', 'السلام', 'اهلا', 'صباح', 'مساء'],
            'fr' => "Bonjour ! Moi, c'est Grigori, l'assistant de la plateforme.\nJe peux vous présenter AgriTwin, vous guider pas à pas dans le site, expliquer vos résultats de simulation et donner des conseils agricoles généraux.",
            'ar' => "مرحبا! أنا Grigori، مساعد المنصة.\nيمكنني تقديم AgriTwin، وإرشادك خطوة بخطوة في الموقع، وشرح نتائج المحاكاة، وتقديم نصائح فلاحية عامة.",
            'suggestions' => ['presentation', 'fonctionnalites', 'debuter'],
        ],
        'presentation' => [
            'mots' => ['agritwin', 'presente', 'presentation', 'c est quoi', 'qu est ce', 'qui es tu', 'tu es qui', 'a quoi sert', 'que fait', 'ce que fait', 'c koi', 'jumeau numerique', 'site~', 'plateforme~', 'application~', 'ما هو', 'ماهو', 'عرف', 'تعريف', 'من انت', 'ماذا يفعل', 'الموقع~', 'المنصة~', 'التطبيق~'],
            'fr' => "AgriTwin est une plateforme agricole intelligente : le « jumeau numérique » de votre exploitation.\nElle réunit vos exploitations, parcelles, cultures et interventions, simule vos récoltes avant de planter (rendement, eau, coûts, marge, risque) et vous propose des conseils adaptés à votre région et à la saison.\nObjectif : prendre de meilleures décisions et préparer une agriculture plus durable.",
            'ar' => "AgriTwin منصة فلاحية ذكية: «التوأم الرقمي» لمستغلّتك.\nتجمع مستغلّاتك وقطع أرضك ومزروعاتك وتدخّلاتك، وتحاكي المحصول قبل الزراعة (المردود، الماء، التكاليف، الربح، المخاطر)، وتقترح نصائح تناسب منطقتك والموسم.\nالهدف: اتخاذ قرارات أفضل وفلاحة أكثر استدامة.",
            'suggestions' => ['fonctionnalites', 'debuter', 'simulation'],
        ],
        'fonctionnalites' => [
            'mots' => ['fonctionnalite', 'module', 'que peux', 'que peut', 'possibilite', 'outil', 'services', 'ميزات', 'خدمات', 'وظائف', 'ماذا يمكن'],
            'fr' => "Les fonctionnalités principales d'AgriTwin :\n• Exploitations et parcelles : décrire vos terres et leur sol.\n• Interventions : noter les travaux faits sur chaque parcelle.\n• Semences : un score d'adaptation au sol et au climat.\n• Plantations et catalogue : planifier les cultures et voir les récoltes à venir.\n• Simulations 3D : tester une culture avant de la planter.\n• Conseils : des conseils selon la culture, la saison et le climat.\n• Journal de bord : observations, actions et alertes de retard.",
            'ar' => "أهم ميزات AgriTwin:\n• المستغلّات وقطع الأرض: وصف أراضيك ونوع تربتها.\n• التدخّلات: تسجيل الأشغال على كل قطعة.\n• البذور: نسبة ملاءمة للتربة والمناخ.\n• المزروعات والكتالوج: تخطيط الزراعات ومتابعة مواعيد الجني.\n• المحاكاة ثلاثية الأبعاد: تجربة زراعة قبل غرسها.\n• النصائح: حسب الزراعة والموسم والمناخ.\n• دفتر المتابعة: الملاحظات والإجراءات وتنبيهات التأخير.",
            'suggestions' => ['debuter', 'parcelle', 'simulation'],
        ],
        'debuter' => [
            'mots' => ['commencer', 'debut', 'debuter', 'nouveau', 'nouvelle utilisatrice', 'premiere fois', 'guide', 'aide', 'aidez', 'etapes', 'par ou', 'utiliser', 'utilisation', 'explique moi', 'comment ca marche', 'mode d emploi', 'كيف ابدا', 'ابدا', 'البداية', 'مساعدة', 'ساعدني', 'جديد~', 'كيف استعمل', 'طريقة الاستعمال'],
            'fr' => "Pour bien commencer, suivez cet ordre :\n1. Créez votre compte agriculteur, puis connectez-vous.\n2. Ajoutez une exploitation (nom, lieu, superficie).\n3. Ajoutez une ou plusieurs parcelles dans cette exploitation.\n4. Consultez les semences conseillées pour vos parcelles.\n5. Lancez une simulation pour tester une culture.\n6. Plantez la culture choisie et suivez-la dans le journal de bord.",
            'ar' => "للبداية، اتّبع هذا الترتيب:\n1. أنشئ حساب فلاح ثم سجّل الدخول.\n2. أضف مستغلّة (الاسم، المكان، المساحة).\n3. أضف قطعة أرض أو أكثر داخل المستغلّة.\n4. اطّلع على البذور المقترحة لقطعك.\n5. أطلق محاكاة لتجربة زراعة.\n6. ازرع الزراعة المختارة وتابعها في دفتر المتابعة.",
            'liens' => [
                'visiteur' => [['Créer un compte', 'FrontOffice/inscription.php'], ['Se connecter', 'FrontOffice/connexion.php']],
                'agriculteur' => [['Mes exploitations', 'FrontOffice/mesExploitations.php']],
            ],
            'suggestions' => ['exploitation', 'parcelle', 'simulation'],
        ],
        'compte' => [
            'mots' => ['compte', 'inscri', 'connexion', 'connecter', 'mot de passe', 'mdp', 'login', 'profil', 'email', 'mail', 'identifiant', 'deconnect', 'حساب', 'تسجيل', 'كلمة السر', 'كلمة المرور', 'دخول', 'البريد'],
            'fr' => "• Pour créer un compte : bouton « Créer un compte », puis nom, prénom, email, téléphone et mot de passe. Le compte créé est un compte agriculteur.\n• Pour vous connecter : bouton « Se connecter » avec votre email et votre mot de passe.\n• Mot de passe oublié : la demande est envoyée à l'administrateur, qui vous donne un mot de passe temporaire à changer à la première connexion.",
            'ar' => "• لإنشاء حساب: زر «Créer un compte» ثم الاسم واللقب والبريد الإلكتروني والهاتف وكلمة المرور. الحساب المُنشأ هو حساب فلاح.\n• لتسجيل الدخول: زر «Se connecter» بالبريد الإلكتروني وكلمة المرور.\n• نسيت كلمة المرور: يُرسل الطلب إلى المشرف الذي يمنحك كلمة مرور مؤقتة تغيّرها عند أول دخول.",
            'liens' => [
                'visiteur' => [['Créer un compte', 'FrontOffice/inscription.php'], ['Se connecter', 'FrontOffice/connexion.php'], ['Mot de passe oublié', 'FrontOffice/motDePasseOublie.php']],
                'agriculteur' => [['Mon profil', 'FrontOffice/profil.php']],
                'admin' => [['Mon profil', 'FrontOffice/profil.php']],
            ],
            'suggestions' => ['debuter', 'presentation'],
        ],
        'exploitation' => [
            'mots' => ['exploitation', 'ferme', 'domaine', 'propriete', 'mon terrain agricole', 'مستغلة', 'ضيعة', 'مزرعة', 'هنشير'],
            'fr' => "Pour ajouter une exploitation :\n1. Ouvrez « Exploitations » dans le menu.\n2. Cliquez sur « Nouvelle exploitation ».\n3. Remplissez le nom, le lieu et la superficie, puis enregistrez.\nVous pourrez ensuite y ajouter vos parcelles.",
            'ar' => "لإضافة مستغلّة:\n1. افتح «Exploitations» في القائمة.\n2. اضغط على «Nouvelle exploitation».\n3. املأ الاسم والمكان والمساحة ثم احفظ.\nبعدها يمكنك إضافة قطع الأرض داخلها.",
            'compte' => true,
            'liens' => ['agriculteur' => [['Mes exploitations', 'FrontOffice/mesExploitations.php']], 'admin' => [['Exploitations (administration)', 'BackOffice/listeExploitations.php']]],
            'suggestions' => ['parcelle', 'debuter'],
        ],
        'parcelle' => [
            'mots' => ['parcelle', 'terrain', 'champ', 'lopin', 'terre~', 'superficie~', 'type de sol', 'قطعة', 'قطعة ارض', 'ارض~', 'حقل'],
            'fr' => "Pour ajouter une parcelle :\n1. Vérifiez que vous avez déjà une exploitation.\n2. Ouvrez « Parcelles » dans le menu, puis cliquez sur « Nouvelle parcelle ».\n3. Choisissez l'exploitation, indiquez le nom, la superficie et le type de sol, puis enregistrez.\nLa fiche de la parcelle permet ensuite d'y planter une culture et d'y noter des interventions.",
            'ar' => "لإضافة قطعة أرض:\n1. تأكّد أن لديك مستغلّة.\n2. افتح «Parcelles» في القائمة ثم اضغط «Nouvelle parcelle».\n3. اختر المستغلّة واكتب الاسم والمساحة ونوع التربة ثم احفظ.\nمن بطاقة القطعة يمكنك بعدها غرس زراعة وتسجيل التدخّلات.",
            'compte' => true,
            'liens' => ['agriculteur' => [['Mes parcelles', 'FrontOffice/mesParcelles.php'], ['Nouvelle parcelle', 'FrontOffice/formParcelle.php']], 'admin' => [['Parcelles (administration)', 'BackOffice/listeParcelles.php']]],
            'suggestions' => ['culture', 'semence', 'simulation'],
        ],
        'culture' => [
            'mots' => ['culture', 'planter', 'plantation', 'catalogue', 'recolte', 'calendrier', 'cultiver', 'semer', 'semis', 'tomate~', 'ble~', 'olivier~', 'orge~', 'piment~', 'pomme de terre~', 'زراعة', 'غرس', 'زرع', 'محصول', 'جني', 'كتالوج', 'طماطم~', 'قمح~', 'زيتون~'],
            'fr' => "Pour ajouter une culture sur une parcelle :\n1. Ouvrez « Plantations », puis cliquez sur « Nouvelle plantation » (ou « Planter une culture » depuis la fiche d'une parcelle).\n2. Choisissez la parcelle, la culture du catalogue, la date de plantation et la superficie.\n3. Enregistrez : la date de récolte prévue apparaît dans votre tableau de bord.\nAstuce : le « Catalogue » et le « Calendrier » indiquent quelles cultures planter à chaque saison.",
            'ar' => "لإضافة زراعة على قطعة أرض:\n1. افتح «Plantations» ثم اضغط «Nouvelle plantation» (أو «Planter une culture» من بطاقة القطعة).\n2. اختر القطعة والزراعة من الكتالوج وتاريخ الغرس والمساحة.\n3. احفظ: يظهر تاريخ الجني المتوقع في لوحة القيادة.\nنصيحة: «Catalogue» و«Calendrier» يبيّنان ما يُزرع في كل موسم.",
            'compte' => true,
            'liens' => ['agriculteur' => [['Mes plantations', 'FrontOffice/mesPlantations.php'], ['Catalogue', 'FrontOffice/catalogue.php'], ['Calendrier', 'FrontOffice/calendrier.php']], 'admin' => [['Catalogue des cultures', 'BackOffice/listeCultures.php']]],
            'suggestions' => ['simulation', 'saison', 'journal'],
        ],
        'semence' => [
            'mots' => ['semence', 'graine', 'variete', 'score', 'adaptation', 'recommandation', 'meilleure pour mon sol', 'بذور', 'بذرة', 'صنف', 'بذر'],
            'fr' => "La page « Semences » compare chaque semence à votre parcelle : type de sol, climat et besoins en eau.\nLe score d'adaptation est en pourcentage : plus il est élevé, plus la semence convient à votre parcelle. Vous pouvez enregistrer une recommandation pour la retrouver plus tard.",
            'ar' => "صفحة «Semences» تقارن كل بذرة بقطعة أرضك: نوع التربة والمناخ والحاجة إلى الماء.\nنسبة الملاءمة بالمئة: كلما ارتفعت كانت البذرة أنسب لقطعتك. يمكنك حفظ توصية للرجوع إليها لاحقا.",
            'compte' => true,
            'liens' => ['agriculteur' => [['Semences conseillées', 'FrontOffice/recommandations.php']], 'admin' => [['Semences (administration)', 'BackOffice/listeSemences.php']]],
            'suggestions' => ['culture', 'simulation'],
        ],
        'simulation' => [
            'mots' => ['simulation', 'simuler', 'tester', 'scenario', 'prevoir', 'prevision', 'estimer', 'estimation', 'calculer', 'calcul', 'avant de planter', 'combien vais', '3d', 'محاكاة', 'تجربة', 'سيناريو', 'حسب', 'توقع', 'قبل الزراعة', 'جرب'],
            'fr' => "Pour lancer une simulation :\n1. Ouvrez « Simulations », puis cliquez sur « Nouvelle simulation » (une parcelle est nécessaire).\n2. Choisissez la parcelle et la culture.\n3. Indiquez la superficie, la pluie (mm), la température moyenne (°C), l'irrigation (mm), l'engrais (kg/ha) et la variation du prix (%).\n4. Enregistrez : AgriTwin calcule le rendement, la production, l'eau, le coût, la marge et le risque, avec une vue 3D de la parcelle.\nVous pouvez changer les paramètres et recalculer : l'historique garde chaque résultat.",
            'ar' => "لإطلاق محاكاة:\n1. افتح «Simulations» ثم اضغط «Nouvelle simulation» (يلزم وجود قطعة أرض).\n2. اختر القطعة والزراعة.\n3. أدخل المساحة والأمطار (مم) ومتوسط الحرارة (°م) والري (مم) والأسمدة (كغ/هك) وتغيّر السعر (%).\n4. احفظ: يحسب AgriTwin المردود والإنتاج والماء والتكلفة والربح ودرجة المخاطرة، مع عرض ثلاثي الأبعاد للقطعة.\nيمكنك تغيير المعطيات وإعادة الحساب: يحتفظ السجلّ بكل النتائج.",
            'compte' => true,
            'liens' => ['agriculteur' => [['Mes simulations', 'FrontOffice/mesSimulations.php'], ['Nouvelle simulation', 'FrontOffice/formSimulation.php']], 'admin' => [['Simulations (administration)', 'BackOffice/listeSimulations.php']]],
            'suggestions' => ['resultat', 'risque', 'irrigation'],
        ],
        'resultat' => [
            'mots' => ['resultat', 'rendement', 'production', 'marge', 'revenu', 'cout', 'facteur', 'comprend', 'interpreter', 'signifie', 'negati', 'perte', 'temperature~', 'نتيجة', 'نتائج', 'مردود', 'انتاج', 'ربح', 'تكلفة', 'عامل', 'خسارة', 'معنى~'],
            'fr' => "Comment lire un résultat de simulation :\n• Rendement (t/ha) = rendement de référence de la culture × facteur eau × facteur température × facteur engrais.\n• Facteur eau : (pluie + irrigation) comparée au besoin de la culture. 1 = besoin couvert ; au-delà de 1,5 fois le besoin, l'excès d'eau le ramène à 0,9.\n• Facteur température : 1 à 20 °C, puis -2,5 % par degré d'écart (minimum 0,5).\n• Facteur engrais : 0,85 sans engrais, jusqu'à 1,10 à partir de 200 kg/ha.\n• Production = rendement × superficie.\n• Marge = revenu (production × prix) - coût (production, engrais et eau ; 1 mm d'irrigation sur 1 ha = 10 m³).",
            'ar' => "كيف تقرأ نتيجة المحاكاة:\n• المردود (طن/هك) = المردود المرجعي للزراعة × عامل الماء × عامل الحرارة × عامل الأسمدة.\n• عامل الماء: (الأمطار + الري) مقارنة بحاجة الزراعة. 1 = الحاجة مغطّاة؛ وإذا تجاوز الماء 1.5 مرة الحاجة ينزل إلى 0.9 بسبب الفائض.\n• عامل الحرارة: 1 عند 20°م، وينقص 2.5% عن كل درجة فرق (الحد الأدنى 0.5).\n• عامل الأسمدة: 0.85 دون أسمدة، حتى 1.10 ابتداء من 200 كغ/هك.\n• الإنتاج = المردود × المساحة.\n• الربح = المداخيل (الإنتاج × السعر) - التكلفة (الإنتاج والأسمدة والماء؛ 1 مم ري على 1 هك = 10 م³).",
            'liens' => ['agriculteur' => [['Mes simulations', 'FrontOffice/mesSimulations.php']]],
            'suggestions' => ['risque', 'ameliorer', 'irrigation'],
        ],
        'risque' => [
            'mots' => ['risque', 'danger', 'rouge', 'مخاطر', 'خطر', 'مخاطرة'],
            'fr' => "Le niveau de risque dépend des conditions = facteur eau × facteur température :\n• faible : conditions de 0,8 ou plus ;\n• moyen : entre 0,6 et 0,8 ;\n• élevé : moins de 0,6.\nUn risque élevé signifie souvent un manque d'eau ou une température loin de 20 °C : augmentez l'irrigation ou choisissez une culture plus adaptée au climat.",
            'ar' => "تعتمد درجة المخاطرة على الظروف = عامل الماء × عامل الحرارة:\n• ضعيفة: 0.8 أو أكثر؛\n• متوسطة: بين 0.6 و0.8؛\n• مرتفعة: أقل من 0.6.\nالمخاطرة المرتفعة تعني غالبا نقص الماء أو حرارة بعيدة عن 20°م: زِد الري أو اختر زراعة أنسب للمناخ.",
            'suggestions' => ['ameliorer', 'irrigation', 'resultat'],
        ],
        'ameliorer' => [
            'mots' => ['ameliorer', 'augmenter', 'optimiser', 'meilleur rendement', 'plus de rendement', 'gagner', 'plus d argent', 'rentab', 'rendement est bas', 'rendement faible', 'depense', 'reduire', 'economiser', 'moins cher', 'pourquoi~', 'bas~', 'تحسين', 'زيادة', 'زيد', 'رفع', 'اكثر'],
            'fr' => "Pour améliorer un résultat de simulation :\n• Si le facteur eau est inférieur à 1, ajoutez de l'irrigation jusqu'à couvrir le besoin, sans dépasser 1,5 fois (excès d'eau).\n• Si le facteur température est bas, choisissez une culture plus adaptée à votre région ou une autre saison.\n• Un peu d'engrais augmente le rendement, mais au-delà de 200 kg/ha il ne sert plus et coûte plus cher.\n• Comparez plusieurs simulations avec le bouton « Comparer » pour choisir la meilleure marge.",
            'ar' => "لتحسين نتيجة المحاكاة:\n• إذا كان عامل الماء أقل من 1، زِد الري حتى تغطية الحاجة دون تجاوز 1.5 مرة (فائض الماء).\n• إذا كان عامل الحرارة منخفضا، اختر زراعة أنسب لمنطقتك أو موسما آخر.\n• قليل من الأسمدة يرفع المردود، لكن بعد 200 كغ/هك لا فائدة منه ويزيد التكلفة.\n• قارن عدة محاكاة بزر «Comparer» لاختيار أفضل ربح.",
            'liens' => ['agriculteur' => [['Mes simulations', 'FrontOffice/mesSimulations.php']]],
            'suggestions' => ['irrigation', 'engrais', 'risque'],
        ],
        'conseil' => [
            'mots' => ['conseil', 'astuce', 'recommande', 'نصيحة', 'نصائح', 'ارشاد'],
            'fr' => "La page « Conseils » vous propose des conseils choisis selon vos cultures, la saison et le climat de votre région, ainsi que ceux à préparer pour la saison prochaine.\nVous pouvez aussi proposer vos propres conseils : ils sont publiés après validation par l'administrateur.\nJe peux aussi répondre à des questions générales : irrigation, engrais, maladies, saisons…",
            'ar' => "صفحة «Conseils» تقترح نصائح حسب زراعاتك والموسم ومناخ منطقتك، وأخرى للتحضير للموسم القادم.\nيمكنك أيضا اقتراح نصائحك: تُنشر بعد موافقة المشرف.\nويمكنني الإجابة عن أسئلة عامة: الري، الأسمدة، الأمراض، المواسم…",
            'compte' => true,
            'liens' => ['agriculteur' => [['Conseils agricoles', 'FrontOffice/conseils.php'], ['Mes conseils', 'FrontOffice/mesConseils.php']], 'admin' => [['Conseils à valider', 'BackOffice/listeConseils.php']]],
            'suggestions' => ['irrigation', 'engrais', 'maladie'],
        ],
        'journal' => [
            'mots' => ['journal', 'observation', 'action', 'alerte', 'retard', 'suivi', 'suivre', 'noter', 'travaux', 'probleme~', 'intervention', 'دفتر', 'ملاحظة', 'اجراء', 'تنبيه', 'تدخل', 'متابعة', 'اشغال', 'مشكلة'],
            'fr' => "Le journal de bord sert à suivre vos parcelles :\n1. Notez une observation (par exemple : feuilles jaunes, présence d'insectes) avec sa gravité.\n2. Ajoutez une action pour y répondre, avec une date prévue.\n3. Changez le statut de l'action quand elle avance. Une alerte apparaît si une action est en retard.\nLes interventions (labour, traitement, irrigation…) se notent depuis la fiche de la parcelle.",
            'ar' => "دفتر المتابعة لمتابعة قطعك:\n1. سجّل ملاحظة (مثلا: أوراق صفراء، وجود حشرات) مع درجة خطورتها.\n2. أضف إجراء للتعامل معها مع تاريخ مبرمج.\n3. غيّر حالة الإجراء مع تقدّمه. يظهر تنبيه إذا تأخّر إجراء.\nالتدخّلات (حرث، معالجة، ري…) تُسجَّل من بطاقة القطعة.",
            'compte' => true,
            'liens' => ['agriculteur' => [['Journal de bord', 'FrontOffice/journal.php']], 'admin' => [['Observations', 'BackOffice/listeObservations.php'], ['Actions', 'BackOffice/listeActions.php']]],
            'suggestions' => ['maladie', 'culture'],
        ],
        'administration' => [
            'mots' => ['admin', 'administrateur', 'administration', 'valider', 'moderer', 'utilisateur', 'مشرف', 'ادارة', 'مستخدم'],
            'fr' => "L'administrateur gère la plateforme depuis l'administration : utilisateurs, catalogue des cultures, semences, validation des conseils proposés par les agriculteurs et réinitialisation des mots de passe.\nIl ne voit pas les mots de passe : il ne peut que donner un mot de passe temporaire.",
            'ar' => "يدير المشرف المنصة من فضاء الإدارة: المستخدمون، كتالوج الزراعات، البذور، الموافقة على النصائح التي يقترحها الفلاحون، وإعادة تعيين كلمات المرور.\nلا يرى كلمات المرور: يمكنه فقط منح كلمة مرور مؤقتة.",
            'liens' => ['admin' => [['Utilisateurs', 'BackOffice/listeUtilisateurs.php'], ['Conseils', 'BackOffice/listeConseils.php']]],
            'suggestions' => ['fonctionnalites', 'conseil'],
        ],
        'irrigation' => [
            'mots' => ['irrigation', 'irriguer', 'arroser', 'arrosage', 'eau', 'goutte', 'goutte a goutte', 'secheresse', 'sec', 'seche', 'humidite', 'pluie~', 'ري', 'سقي', 'الماء', 'ماء', 'جفاف', 'تقطير', 'رطوبة', 'جافة'],
            'fr' => "Conseils généraux d'irrigation :\n• Arrosez tôt le matin ou le soir pour limiter l'évaporation.\n• Le goutte-à-goutte économise souvent 30 à 50 % d'eau par rapport à l'aspersion.\n• Arrosez moins souvent mais en profondeur : les racines descendent et résistent mieux à la sécheresse.\n• Un paillage (paille, broyat) garde l'humidité du sol.\n• Vérifiez l'humidité du sol avant d'arroser, surtout après une pluie.",
            'ar' => "نصائح عامة للري:\n• اسقِ صباحا باكرا أو مساء للتقليل من التبخّر.\n• الري قطرة بقطرة يوفّر غالبا 30 إلى 50% من الماء مقارنة بالرش.\n• اسقِ بتواتر أقل لكن بعمق: تنزل الجذور وتقاوم الجفاف أفضل.\n• التغطية (تبن، بقايا نباتية) تحفظ رطوبة التربة.\n• تحقّق من رطوبة التربة قبل السقي، خاصة بعد المطر.",
            'suggestions' => ['engrais', 'saison', 'ameliorer'],
        ],
        'engrais' => [
            'mots' => ['engrais', 'fertilis', 'compost', 'fumier', 'azote', 'sol~', 'terre~', 'nutriment', 'enrichir', 'pauvre', 'amender', 'سماد', 'اسمدة', 'تسميد', 'تربة', 'دبال', 'فقيرة'],
            'fr' => "Conseils généraux pour le sol et les engrais :\n• Faites une analyse de sol tous les 3 à 4 ans pour connaître ses besoins réels.\n• Le compost et le fumier bien décomposé améliorent la structure du sol et sa réserve en eau.\n• Fractionnez l'azote en plusieurs apports plutôt qu'en une seule fois.\n• Alternez les cultures (céréales, légumineuses) : les légumineuses enrichissent le sol en azote.\n• Trop d'engrais coûte cher et pollue les nappes d'eau.",
            'ar' => "نصائح عامة للتربة والأسمدة:\n• حلّل التربة كل 3 إلى 4 سنوات لمعرفة حاجتها الحقيقية.\n• السماد العضوي والروث المتحلّل يحسّنان بنية التربة وقدرتها على حفظ الماء.\n• وزّع الآزوت على عدّة دفعات بدل دفعة واحدة.\n• داول بين الزراعات (حبوب، بقول): البقول تُغني التربة بالآزوت.\n• كثرة الأسمدة مكلفة وتلوّث المياه الجوفية.",
            'suggestions' => ['irrigation', 'maladie', 'saison'],
        ],
        'maladie' => [
            'mots' => ['maladie', 'malade', 'ravageur', 'insecte', 'puceron', 'mouche', 'champignon', 'parasite', 'traitement', 'traiter', 'feuille jaune', 'jaun', 'pourri', 'tache', 'fane', 'mildiou', 'مرض', 'امراض', 'افة', 'حشرات', 'حشرة', 'فطريات', 'علاج', 'صفراء', 'اصفر', 'ذبول', 'تعفن', 'مريض'],
            'fr' => "Conseils généraux contre les maladies et les ravageurs :\n• Observez vos cultures chaque semaine et notez ce que vous voyez dans le journal de bord.\n• Retirez rapidement les plantes ou les fruits malades.\n• Alternez les cultures et évitez l'excès d'eau, qui favorise les champignons.\n• Les pièges (jaunes collants, pièges à phéromones) aident à surveiller les insectes, par exemple la mouche de l'olive.\n• Pour un traitement chimique, demandez l'avis d'un technicien agricole et respectez les doses.",
            'ar' => "نصائح عامة ضد الأمراض والآفات:\n• راقب زراعاتك كل أسبوع وسجّل ملاحظاتك في دفتر المتابعة.\n• أزل بسرعة النباتات أو الثمار المريضة.\n• داول الزراعات وتجنّب فائض الماء الذي يساعد على الفطريات.\n• المصائد (الصفراء اللاصقة، مصائد الفيرومون) تساعد على مراقبة الحشرات مثل ذبابة الزيتون.\n• للمعالجة الكيميائية، استشر تقنيا فلاحيا واحترم الجرعات.",
            'suggestions' => ['journal', 'engrais', 'irrigation'],
        ],
        'saison' => [
            'mots' => ['saison', 'quand planter', 'quand semer', 'que planter', 'que semer', 'quand recolter', 'periode', 'hiver', 'printemps', 'ete', 'automne', 'en hiver', 'en ete', 'en automne', 'au printemps', 'chaleur', 'chaud', 'froid', 'canicule', 'gel', 'du gel', 'contre le gel', 'climat', 'meteo', 'موسم', 'متى~', 'ماذا ازرع', 'ماذا نزرع', 'شنو نزرع', 'شتاء', 'ربيع', 'صيف', 'خريف', 'حرارة', 'حار', 'برد', 'مناخ', 'طقس'],
            'fr' => "Repères généraux pour un climat méditerranéen comme celui de la Tunisie :\n• Automne : semis des céréales (blé, orge) et des légumineuses.\n• Hiver : plantation des arbres fruitiers, taille, récolte des olives et des agrumes.\n• Printemps : plantation des cultures maraîchères (tomate, piment, pomme de terre).\n• Été : irrigation régulière, récolte des céréales et des fruits ; protégez les cultures de la chaleur (paillage, arrosage le soir).\nLe « Calendrier » d'AgriTwin donne les périodes conseillées pour chaque culture.",
            'ar' => "معالم عامة لمناخ متوسطي مثل مناخ تونس:\n• الخريف: بذر الحبوب (قمح، شعير) والبقول.\n• الشتاء: غراسة الأشجار المثمرة، التقليم، جني الزيتون والقوارص.\n• الربيع: زراعة الخضروات (طماطم، فلفل، بطاطا).\n• الصيف: ري منتظم، حصاد الحبوب والغلال؛ احمِ الزراعات من الحرارة (تغطية، سقي مسائي).\n«Calendrier» في AgriTwin يعطي الفترات المناسبة لكل زراعة.",
            'liens' => ['agriculteur' => [['Calendrier', 'FrontOffice/calendrier.php']]],
            'suggestions' => ['culture', 'irrigation'],
        ],
        'merci' => [
            'mots' => ['merci', 'au revoir', 'bye', 'parfait', 'super', 'شكرا', 'مع السلامة', 'وداعا'],
            'fr' => "Avec plaisir ! N'hésitez pas à revenir vers moi si vous avez une autre question. Bonne culture !",
            'ar' => "بكل سرور! لا تتردّد في العودة إليّ إذا كان لديك سؤال آخر. موسم موفّق!",
            'suggestions' => ['fonctionnalites', 'conseil'],
        ],
    ];

    // Données que l'assistant sait compter (questions « combien… ? ») : mots-clés, noms et page à ouvrir
    public const DONNEES = [
        'exploitation' => ['mots' => ['exploitation', 'ferme', 'مستغلة', 'ضيعة', 'مزرعة'],
            'singulier' => ['fr' => 'exploitation', 'ar' => 'المستغلّات'], 'pluriel' => ['fr' => 'exploitations', 'ar' => 'المستغلّات'],
            'liens' => ['agriculteur' => ['Mes exploitations', 'FrontOffice/mesExploitations.php'], 'admin' => ['Exploitations', 'BackOffice/listeExploitations.php']]],
        'parcelle' => ['mots' => ['parcelle', 'terrain', 'champ', 'قطعة', 'قطع', 'ارض', 'اراضي'],
            'singulier' => ['fr' => 'parcelle', 'ar' => 'قطع الأرض'], 'pluriel' => ['fr' => 'parcelles', 'ar' => 'قطع الأرض'],
            'liens' => ['agriculteur' => ['Mes parcelles', 'FrontOffice/mesParcelles.php'], 'admin' => ['Parcelles', 'BackOffice/listeParcelles.php']]],
        'plantation' => ['mots' => ['plantation', 'culture', 'زراعة', 'زراعات', 'مزروعات', 'غراسة'],
            'singulier' => ['fr' => 'plantation', 'ar' => 'الزراعات'], 'pluriel' => ['fr' => 'plantations', 'ar' => 'الزراعات'],
            'liens' => ['agriculteur' => ['Mes plantations', 'FrontOffice/mesPlantations.php'], 'admin' => ['Plantations', 'BackOffice/listePlantations.php']]],
        'simulation' => ['mots' => ['simulation', 'محاكاة'],
            'singulier' => ['fr' => 'simulation', 'ar' => 'المحاكاة'], 'pluriel' => ['fr' => 'simulations', 'ar' => 'المحاكاة'],
            'liens' => ['agriculteur' => ['Mes simulations', 'FrontOffice/mesSimulations.php'], 'admin' => ['Simulations', 'BackOffice/listeSimulations.php']]],
        'observation' => ['mots' => ['observation', 'ملاحظة', 'ملاحظات'],
            'singulier' => ['fr' => 'observation', 'ar' => 'الملاحظات'], 'pluriel' => ['fr' => 'observations', 'ar' => 'الملاحظات'],
            'liens' => ['agriculteur' => ['Journal de bord', 'FrontOffice/journal.php'], 'admin' => ['Observations', 'BackOffice/listeObservations.php']]],
        'action' => ['mots' => ['action', 'اجراء', 'اجراءات'],
            'singulier' => ['fr' => 'action', 'ar' => 'الإجراءات'], 'pluriel' => ['fr' => 'actions', 'ar' => 'الإجراءات'],
            'liens' => ['agriculteur' => ['Journal de bord', 'FrontOffice/journal.php'], 'admin' => ['Actions', 'BackOffice/listeActions.php']]],
        'utilisateur' => ['mots' => ['utilisateur', 'agriculteur', 'membre', 'inscrit', 'compte', 'مستخدم', 'فلاح'],
            'singulier' => ['fr' => 'utilisateur', 'ar' => 'المستخدمون'], 'pluriel' => ['fr' => 'utilisateurs', 'ar' => 'المستخدمون'],
            'liens' => ['admin' => ['Utilisateurs', 'BackOffice/listeUtilisateurs.php']]],
    ];

    // Réponse quand aucun thème ne correspond
    public const INCONNU = [
        'fr' => "Je n'ai pas bien compris votre question. Je peux vous aider sur :\n• la présentation et les fonctionnalités d'AgriTwin ;\n• l'ajout d'une exploitation, d'une parcelle, d'une culture ou d'une simulation ;\n• la lecture des résultats de simulation ;\n• des conseils généraux : irrigation, engrais, maladies, saisons.\nEssayez avec des mots simples, par exemple « Comment ajouter une parcelle ? ».",
        'ar' => "لم أفهم سؤالك جيدا. يمكنني مساعدتك في:\n• تقديم AgriTwin وميزاته؛\n• إضافة مستغلّة أو قطعة أرض أو زراعة أو محاكاة؛\n• قراءة نتائج المحاكاة؛\n• نصائح عامة: الري، الأسمدة، الأمراض، المواسم.\nجرّب كلمات بسيطة، مثلا «كيف أضيف قطعة أرض؟».",
        'suggestions' => ['presentation', 'parcelle', 'resultat'],
    ];

    // Texte des suggestions (boutons sous la conversation)
    public const SUGGESTIONS = [
        'presentation'    => ['fr' => "Présente AgriTwin", 'ar' => "ما هو AgriTwin؟"],
        'fonctionnalites' => ['fr' => "Quelles sont les fonctionnalités ?", 'ar' => "ما هي الميزات؟"],
        'debuter'         => ['fr' => "Par où commencer ?", 'ar' => "كيف أبدأ؟"],
        'exploitation'    => ['fr' => "Comment ajouter une exploitation ?", 'ar' => "كيف أضيف مستغلّة؟"],
        'parcelle'        => ['fr' => "Comment ajouter une parcelle ?", 'ar' => "كيف أضيف قطعة أرض؟"],
        'culture'         => ['fr' => "Comment ajouter une culture ?", 'ar' => "كيف أضيف زراعة؟"],
        'semence'         => ['fr' => "Comment choisir une semence ?", 'ar' => "كيف أختار البذور؟"],
        'simulation'      => ['fr' => "Comment lancer une simulation ?", 'ar' => "كيف أطلق محاكاة؟"],
        'resultat'        => ['fr' => "Comment lire un résultat de simulation ?", 'ar' => "كيف أقرأ نتيجة المحاكاة؟"],
        'risque'          => ['fr' => "Que signifie le niveau de risque ?", 'ar' => "ماذا تعني درجة المخاطرة؟"],
        'ameliorer'       => ['fr' => "Comment améliorer mon rendement ?", 'ar' => "كيف أحسّن المردود؟"],
        'conseil'         => ['fr' => "Où trouver des conseils ?", 'ar' => "أين أجد النصائح؟"],
        'journal'         => ['fr' => "À quoi sert le journal de bord ?", 'ar' => "ما فائدة دفتر المتابعة؟"],
        'irrigation'      => ['fr' => "Conseils d'irrigation", 'ar' => "نصائح للري"],
        'engrais'         => ['fr' => "Conseils pour le sol et les engrais", 'ar' => "نصائح للتربة والأسمدة"],
        'maladie'         => ['fr' => "Lutter contre les maladies", 'ar' => "مكافحة الأمراض"],
        'saison'          => ['fr' => "Que planter selon la saison ?", 'ar' => "ماذا أزرع حسب الموسم؟"],
    ];
}
?>
