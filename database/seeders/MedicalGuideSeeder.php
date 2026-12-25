<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\MedicalGuide;
use Illuminate\Database\Seeder;

class MedicalGuideSeeder extends Seeder
{
    public function run(): void
    {
        $guides = [
            [
                'category' => 'spine',
                'slug_fr' => 'hernie-discale-irm-faut-il-operer',
                'slug_ar' => 'الانزلاق-الغضروفي-الرنين-المغناطيسي-الجراحة',
                'title_fr' => "Hernie discale sur l'IRM : faut-il vraiment opérer ?",
                'title_ar' => 'الانزلاق الغضروفي في الرنين المغناطيسي: هل الجراحة ضرورية حقاً؟',
                'direct_answer_fr' => "Non, la majorité des hernies discales visibles sur l'IRM ne nécessitent pas d'intervention chirurgicale. En l'absence de déficit moteur ou de trouble sphinctérien, un traitement conservateur associant antalgiques ciblés et rééducation fonctionnelle permet généralement une amélioration nette en 6 à 12 semaines.",
                'direct_answer_ar' => 'لا، أغلب حالات الانزلاق الغضروفي الظاهرة في صورة الرنين المغناطيسي لا تحتاج إلى تدخل جراحي. عند غياب الضعف العضلي الحاد أو اضطرابات التحكم، يؤدي العلاج التحفظي المدمج مع التأهيل الوظيفي عادةً إلى تحسن واضح خلال 6 إلى 12 أسبوعاً.',
                'body_fr' => "## Pourquoi l'image IRM ne suffit-elle pas à décider d'une chirurgie ?\n\nUne hernie discale peut être présente chez des personnes sans aucune douleur sciatique. La décision thérapeutique repose toujours sur la concordance entre votre examen clinique, le trajet exact de la douleur et les coupes IRM.\n\n## Quand la rééducation reste-t-elle prioritaire ?\n\n- Douleur lombaire ou sciatique modérée à contrôlable sans perte de force.\n- Amélioration progressive des symptômes au repos relatif et à la marche.\n- Absence de signe de compression sévère de la queue de cheval.\n\n## Drapeaux rouges nécessitant une urgence immédiate\n\nConsultez immédiatement un service d'urgences en cas de faiblesse brutale du pied, de perte de sensibilité du périnée ou de difficultés urinaires soudaines.",
                'body_ar' => "## لماذا لا تكفي صورة الرنين وحدها لاتخاذ قرار الجراحة؟\n\nقد يظهر الانزلاق الغضروفي عند أشخاص لا يعانون من أي ألم. يعتمد القرار الطبي دائماً على التطابق بين الفحص السريري، مسار الألم الفعلي، ومقاطع الرنين المغناطيسي.\n\n## متى يكون العلاج التحفظي والتأهيل هو الخيار الأول؟\n\n- ألم ظهر أو عرق نسا قابل للسيطرة دون ضعف حركي.\n- تحسن تدريجي في الأعراض مع الحركة المضبوطة وتمارين التثبيت.\n- غياب علامات الضغط العصبي الخطير.\n\n## علامات تستدعي التوجه الفوري للاستعجالات\n\nيجب التوجه فوراً إلى أقرب مصلحة استعجالات عند حدوث سقوط مفاجئ للقدم، تنميل في منطقة الحوض، أو اضطراب مفاجئ في التحكم بالبول أو البراز.",
                'meta_description_fr' => "Hernie discale à l'IRM : comprendre quand la rééducation suffit et quels signes imposent un avis chirurgical ou urgent.",
                'meta_description_ar' => 'تعرف متى يُعالج الانزلاق الغضروفي في الرنين المغناطيسي بالتأهيل التحفظي ومتى يستدعي تقييماً جراحياً أو استعجالياً.',
                'last_reviewed_at' => '2026-12-15',
                'is_published' => true,
            ],
            [
                'category' => 'knee',
                'slug_fr' => 'arthrose-du-genou-quand-envisager-prothese',
                'slug_ar' => 'خشونة-الركبة-متى-نلجأ-لاستبدال-المفصل',
                'title_fr' => 'Arthrose du genou (gonarthrose) : quand envisager la prothèse ?',
                'title_ar' => 'خشونة الركبة: متى يصبح استبدال المفصل خياراً مطروحاً فعلاً؟',
                'direct_answer_fr' => "La prothèse totale de genou n'est envisagée qu'en cas d'arthrose radiologique avancée accompagnée d'une douleur chronique invalidante résistant à plusieurs mois de prise en charge conservatrice bien conduite. L'âge, le périmètre de marche et l'alignement mécanique guident la décision.",
                'direct_answer_ar' => 'لا يُطرح تركيب المفصل الصناعي للركبة إلا في حالات التآكل المتقدم الظاهر بالأشعة، مع ألم مزمن يعيق الحياة اليومية رغم الالتزام بعدة أشهر من العلاج التحفظي والتأهيل المنظم.',
                'body_fr' => "## Évaluer la discordance entre radiographie et douleur\n\nDes clichés en charge (debout) sont indispensables pour apprécier le pincement articulaire réel. Un stade radiologique modéré associé à une douleur importante nécessite souvent d'explorer un déconditionnement musculaire ou une cause méniscale.\n\n## Options conservatrices avant toute chirurgie\n\n- Renforcement ciblé du quadriceps et des stabilisateurs de hanche.\n- Adaptation des charges, semelles orthopédiques si désaxation et gestion pondérale.\n- Traitements médicamenteux ou infiltrations discutés selon le bilan clinique.",
                'body_ar' => "## مقارنة الأشعة السينية بشدة الألم الفعلي\n\nتعد الأشعة السينية بوضعية الوقوف ضرورية لتقييم تضيق المفصل بدقة. غالباً ما يرتبط الألم القوي مع خشونة متوسطة بضعف عضلي أو سبب في الغضروف الهلالي.\n\n## البدائل التحفظية قبل قرار الجراحة\n\n- تقوية عضلات الفخذ الأمامية ومثبتات الورك.\n- تعديل نمط الحركة وخفض الحمل على المفصل مع برنامج وزن صحي.\n- مراجعة خيارات الحقن الموضعية أو العلاج الدوائي حسب التقييم السريري.",
                'meta_description_fr' => "Gonarthrose : critères cliniques et radiologiques avant d'envisager une prothèse totale du genou.",
                'meta_description_ar' => 'معايير طبية واضحة لتقييم خشونة الركبة وفرص العلاج التحفظي قبل التفكير في المفصل الصناعي.',
                'last_reviewed_at' => '2026-12-15',
                'is_published' => true,
            ],
            [
                'category' => 'shoulder',
                'slug_fr' => 'coiffe-des-rotateurs-reeducation-ou-infiltration',
                'slug_ar' => 'التهاب-أوتار-الكفة-المدورة-التأهيل-أم-الحقن',
                'title_fr' => 'Tendinopathie de la coiffe des rotateurs : rééducation ou infiltration ?',
                'title_ar' => 'التهاب أوتار الكفة المدورة في الكتف: التأهيل أم الحقن؟',
                'direct_answer_fr' => "Dans la grande majorité des tendinopathies de l'épaule sans rupture transfixiante aiguë, la rééducation active de recentrage scapulaire constitue le traitement de fond. Une infiltration échoguidée peut calmer une crise inflammatoire nocturne afin de rendre la kinésithérapie tolérable.",
                'direct_answer_ar' => 'في معظم حالات اعتلال أوتار الكتف دون تمزق كامل حاد، يمثل التأهيل الوظيفي لتوازن لوح الكتف العلاج الأساسي. قد يُستخدم الحقن الموضعي لتهدئة الألم الليلي الشديد حتى يتمكن المريض من إتمام التمارين.',
                'body_fr' => "## Rôle de l'échographie et de l'IRM de l'épaule\n\nL'imagerie permet de distinguer une simple tendinopathie d'une calcification ou d'une rupture tendineuse. Un couple radiographie standard + échographie bien réalisée suffit souvent en première intention.\n\n## Points clés du protocole de rééducation\n\n- Rééquilibrage des muscles fixateurs de l'omoplate.\n- Correction posturale progressive sans déclencher de conflit douloureux.\n- Éviter les immobilisations prolongées qui favorisent l'enraidissement.",
                'body_ar' => "## دور السونار والرنين المغناطيسي للكتف\n\nيساعد التصوير على التمييز بين الالتهاب البسيط أو التكلسات أو التمزق الجزئي والكامل. غالباً ما تكفي الأشعة العادية مع السونار في المرحلة الأولى.\n\n## أساسيات برنامج التأهيل الناجح\n\n- تقوية العضلات المثبتة للوح الكتف.\n- استعادة المدى الحركي تدريجياً دون استفزاز الألم الحاد.\n- تجنب تثبيت الذراع لفترات طويلة لتفادي تيبس المفصل.",
                'meta_description_fr' => "Douleur d'épaule et coiffe des rotateurs : quand privilégier la rééducation fonctionnelle ou l'infiltration.",
                'meta_description_ar' => 'دليل طبي مبسط للمقارنة بين التأهيل الوظيفي والحقن الموضعي في التهابات أوتار الكتف.',
                'last_reviewed_at' => '2026-12-15',
                'is_published' => true,
            ],
            [
                'category' => 'metabolic_joint',
                'slug_fr' => 'diabete-surpoids-douleurs-articulaires-lien',
                'slug_ar' => 'السكري-وزيادة-الوزن-وآلام-المفاصل-العلاقة',
                'title_fr' => 'Diabète, surpoids et douleurs articulaires : quel est le lien ?',
                'title_ar' => 'السكري وزيادة الوزن وآلام المفاصل: ما هي العلاقة الطبية؟',
                'direct_answer_fr' => "Le surpoids augmente la charge mécanique sur les genoux et les hanches, tandis que l'hyperglycémie chronique entretient une inflammation de bas grade qui fragilise les tendons et peut favoriser des raideurs comme la capsulite rétractile de l'épaule.",
                'direct_answer_ar' => 'تزيد السمنة من الحمل الميكانيكي على الركبتين والوركين، في حين يسهم ارتفاع السكر المزمن في التهاب خفيف يضعف الأوتار ويزيد احتمال تيبس المفاصل مثل الكتف المتجمد.',
                'body_fr' => "## Approche conjointe métabolique et orthopédique\n\nRéduire la douleur articulaire durablement impose souvent de combiner la rééducation fonctionnelle avec un meilleur équilibre glycémique et une activité physique adaptée à faible impact.\n\n## Activités recommandées en cas de douleur chronique\n\n- Marche fractionnée progressive sur terrain plat.\n- Vélo d'appartement ou exercices aquatiques à décharge articulaire.\n- Renforcement musculaire doux encadré selon les capacités cardiaques et articulaires.",
                'body_ar' => "## مقاربة مشتركة بين التوازن الاستقلابي والتأهيل الحركي\n\nيتطلب التخفيف المستدام للألم المفصلي دمج التأهيل الوظيفي مع ضبط أفضل لمستوى السكر ونشاط بدني تدريجي منخفض الصدمات.\n\n## أنشطة آمنة لحماية المفاصل\n\n- المشي التدريجي المتقطع على أرض مستوية.\n- الدراجة الثابتة أو التمارين المائية التي تخفف الحمل عن الركبة.\n- تقوية عضلية لطيفة تتناسب مع قدرات القلب والمفاصل.",
                'meta_description_fr' => "Comprendre l'impact du diabète et du surpoids sur l'arthrose, les tendons et la rééducation articulaire.",
                'meta_description_ar' => 'تعرف على تأثير داء السكري وزيادة الوزن على خشونة المفاصل والأوتار وكيفية بناء خطة حركة آمنة.',
                'last_reviewed_at' => '2026-12-15',
                'is_published' => true,
            ],
        ];

        $baslimane = Doctor::where('slug', 'baslimane')->firstOrFail();

        foreach ($guides as $guide) {
            MedicalGuide::updateOrCreate(
                ['doctor_id' => $baslimane->id, 'slug_fr' => $guide['slug_fr']],
                array_merge($guide, ['doctor_id' => $baslimane->id])
            );
        }
    }
}
