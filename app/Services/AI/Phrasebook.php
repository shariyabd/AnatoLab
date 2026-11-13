<?php

declare(strict_types=1);

namespace App\Services\AI;

/**
 * Every sentence the AI lane composes itself, in English and Bangla
 * (handover 19, lane B-TUTOR-BN).
 *
 * The offline tutor, the agents' templated summaries and the notes the tutor
 * adds under an answer are server-composed prose, not catalog strings a page
 * renders: they are assembled around names and facts read from the database,
 * so they live beside the code that fills them rather than in lang/ui (which
 * is shipped to every page).
 *
 * Placeholders are `{name}`. A filter after a bar adapts the value to Bangla
 * grammar and is a no-op in English:
 *
 *   {organ|of}   genitive — পাকস্থলীর, হৃৎপিণ্ডের, যকৃতের
 *   {name|ofb}   bold + genitive ending — **ফান্ডাস**ের
 *   {name|in}    locative — মহাধমনিতে, নিলয়ে
 *   {name|inb}   bold + locative ending
 *
 * Under `bn` every ASCII digit in a filled value becomes a Bangla digit, so a
 * score reads ৭২%, never 72%.
 *
 * The English entries are exactly the wording the tutor used before Bangla
 * existed; tests pin several of them.
 */
final class Phrasebook
{
    private const EN = [
        // ---- Offline tutor: structures -----------------------------------
        'tutor.in_short' => '**In short:** {text}',
        'tutor.where_it_is' => '**Where it is:** {text}',
        'tutor.how_connects' => '**How it connects:** the {name} {text}.',
        'tutor.name_lead' => 'Its Terminologia Anatomica name is **{ta}** — the international, language-independent name anatomists use.',
        'tutor.what_it_does' => '**What it does:** {text}',
        'tutor.notes_silent' => 'The curated notes for the {name} do not cover that directly. Here is what they do say:',
        'tutor.bullet_function' => '- **Function:** {text}',
        'tutor.bullet_location' => '- **Location:** {text}',
        'tutor.bullet_connections' => '- **Connections:** {text}',
        'tutor.compare_empty' => '**Compared with the {name}:** select it on the model to see how the two differ.',
        'tutor.compare' => '**Compared with the {name}:** {text}',
        'tutor.its_job' => 'Its job: {text}',
        'tutor.explain_does' => '- **What it does:** {text}',
        'tutor.explain_where' => '- **Where it is:** {text}',
        'tutor.explain_connects' => '- **How it connects:** {text}',
        'tutor.explain_part_of' => '- **Part of:** the {organ}',
        'tutor.hint_where' => '**Hint:** start with where it sits — {text}',
        'tutor.hint_shape' => '**Hint:** start with the shape and position of the {name} on the model.',
        'tutor.hint_neighbours' => 'Now look at its neighbours: {names}. What does sitting between them suggest about its job?',
        'tutor.hint_job' => 'What would the {name} need to be like to do its job well?',
        'tutor.mistake' => '*You recently mixed this area up with **{name}** — compare the two on the model.*',
        'tutor.from_reference' => '**From the course reference:** {text}',
        'tutor.rel_flows_into' => 'flows into **{name}**',
        'tutor.rel_part_of' => 'is part of **{name}**',
        'tutor.rel_counterpart' => 'mirrors **{name}**',
        'tutor.rel_next_to' => 'sits next to **{name}**',

        // ---- Offline tutor: organs ---------------------------------------
        'tutor.part_that_does' => '**The part that does this: {name}.** {text}',
        'tutor.parts_that_do' => '**The parts that do this:**',
        'tutor.why_medical' => '**Why it matters medically:** {text}',
        'tutor.parts_to_explore' => '- **Parts to explore:** {list}',
        'tutor.did_you_know' => '**Did you know?** {text}',
        'tutor.organ_hint_empty' => '**Hint:** think about the {organ}\'s job first — what goes in, and what comes out? Everything about its shape follows from that.',
        'tutor.organ_hint' => "**Hint:** the {organ} has {count} parts you can select, such as {names}.\n\nPick one and ask two questions: what does it do, and what is it connected to?",

        // ---- Offline tutor: the organ's story (handover 19) --------------
        'tutor.story_communication' => '**How the {organ} communicates with the rest of the body** — in its own words:',
        'tutor.story_communication_with' => '**How the {organ} and the {partner} communicate** — in the {organ}\'s own words:',
        'tutor.story_harms' => '**What harms the {organ}**',
        'tutor.story_harms_conditions' => '*Over time these can lead to conditions such as {list}.*',
        'tutor.story_needs' => '**What the {organ} needs to stay healthy**',
        'tutor.story_works' => '**How the {organ} works**',
        'tutor.story_conditions' => '**Conditions that affect the {organ}**',
        'tutor.story_conditions_note' => '*Explore shows each one beside the healthy organ as an illustrative picture. This explains how the body works — a question about your own health belongs with a doctor.*',
        'tutor.channel_nerve' => 'through nerves',
        'tutor.channel_hormone' => 'through hormones',
        'tutor.channel_blood' => 'through the blood',
        'tutor.channel_lymph' => 'through lymph',
        'tutor.channel_mechanical' => 'by direct pressure and movement',

        // ---- Quiz hints --------------------------------------------------
        'tutor.quiz_authored' => '**Hint:** {hint}',
        'tutor.quiz_slow' => '**Hint:** slow down and find the words in the question that do the work.',
        'tutor.quiz_keywords' => 'The key words here are {words}.',
        'tutor.quiz_mcq_1' => '- For each option, recall what it does and where it sits.',
        'tutor.quiz_mcq_2' => '- Cross out any option that belongs to a different organ or does a different job.',
        'tutor.quiz_spatial_1' => '- Rotate the model and look at position first: top or bottom, front or back, left or right.',
        'tutor.quiz_spatial_2' => '- Then check the neighbours — the right part sits next to the parts the question implies.',
        'tutor.quiz_short_1' => '- Answer in a few words, using the anatomical name if you know it.',
        'tutor.quiz_short_2' => '- Think about what the part does, then name it.',
        'tutor.quiz_careful' => 'Careful — you recently picked **{name}** by mistake. Check it is really what the question describes.',
        'tutor.quiz_rule_out' => 'Which option fits best once you have ruled the others out?',
        'tutor.quiz_fits' => 'Which option fits **{word}** best?',

        // ---- No subject --------------------------------------------------
        'tutor.select_more' => 'Select an organ or a part in Explore and I can go into more detail.',
        'tutor.no_match' => 'I could not match that question to the course notes.',
        'tutor.try_selecting_example' => 'Try selecting an organ or a structure in Explore, or ask about a named part — for example, **{example}**',
        'tutor.try_selecting' => 'Try selecting an organ or a structure in Explore, or ask about a named part.',

        // ---- Follow-up chips ---------------------------------------------
        'follow.what_does' => 'What does the {name} do?',
        'follow.where_is' => 'Where is the {name}?',
        'follow.where_are' => 'Where are the {name}?',
        'follow.connected' => 'What is the {name} connected to?',
        'follow.communicate' => 'How does the {organ} communicate with other organs?',
        'follow.harms' => 'What harms the {organ}?',
        'follow.needs' => 'What does the {organ} need to stay healthy?',
        'follow.works' => 'How does the {organ} work?',
        'follow.conditions' => 'What conditions affect the {organ}?',

        // ---- The tutor service -------------------------------------------
        'service.q_hint_quiz' => 'Give me a hint for this quiz question.',
        'service.q_explain' => 'Explain {subject}.',
        'service.q_hint' => 'Give me a hint about {subject}.',
        'service.q_ask' => 'Tell me about {subject}.',
        'service.this_structure' => 'this structure',
        'service.note_curated' => 'No indexed source matched this question, so this answer uses the curated notes for {name} and well-established anatomy.',
        'service.note_general' => 'No indexed source matched this question, so this answer comes from well-established anatomy rather than a cited document.',
        'service.note_offline' => 'This answer is composed from the course\'s own curated notes.',
        'validator.fallback' => 'I can\'t answer that one as asked. I can explain how a structure works, what it does, and how it fits into the organ around it — try asking about the part you have selected, and keep it to how the body works rather than to anyone\'s own health.',

        // ---- Study Coach -------------------------------------------------
        'coach.reason' => 'Answered correctly {correct} of {attempts} time{s}',
        'coach.reason_hinted' => ', {hinted} with a hint.',
        'coach.reason_end' => '.',
        'coach.organ_reason' => 'Mastery is {score}%, below the {target}% target.',
        'coach.lesson_detail' => 'A guided lesson on the {organ} — the quickest way to shore up your weakest area.',
        'coach.recommended_detail' => 'Recommended from your progress on the {organ}.',
        'coach.revisit_title' => 'Revisit the {name}',
        'coach.revisit_detail' => 'Find it on the {organ} model, then read what it does and what it connects to.',
        'coach.explore_title' => 'Explore the {organ}',
        'coach.explore_detail' => 'Rotate the model and select each part to learn its name, job and position.',
        'coach.review_title' => 'Review your flashcards',
        'coach.review_detail' => 'A few minutes of spaced review makes today\'s corrections stick.',
        'coach.exam_title' => 'Check yourself with a practice exam',
        'coach.exam_detail' => 'A short practice session shows where you stand.',
        'coach.exam_detail_organ' => 'Take a short practice session that includes the {organ} and see how far you have moved.',
        'coach.summary_new' => 'You\'re just getting started, so this plan builds a baseline: start with {first}, then take a short practice exam to see where you stand.',
        'coach.summary_weak' => 'Your weakest area right now is the {name} at {percent}% mastery{others}. Start with "{first}", then check yourself with a practice exam.',
        'coach.summary_others' => ', followed by {list}',
        'coach.default_first' => 'explore an organ',

        // ---- Examiner ----------------------------------------------------
        'debrief.default_title' => 'this assessment',
        'debrief.strength_organ' => '{name}: {correct} of {total} correct ({percent}%)',
        'debrief.passed_with' => 'You passed with {percent}%',
        'debrief.best_area' => 'Your best area was the {name} ({percent}%)',
        'debrief.focus_missed' => '{name}: missed {missed} time{s}',
        'debrief.next_revisit' => 'Revisit the {name} on the model',
        'debrief.next_lesson' => 'Take the lesson "{title}"',
        'debrief.next_explore' => 'Explore the {name}',
        'debrief.next_flashcards' => 'Review the structures you missed as flashcards',
        'debrief.next_exam' => 'Try another practice exam',
        'debrief.sum_passed' => 'You passed {title} with {percent}% (pass mark {pass}%).',
        'debrief.sum_failed' => 'You scored {percent}% on {title}, {gap} percentage points short of the {pass}% pass mark.',
        'debrief.sum_best_worst' => 'Your strongest area was the {best} ({bp}%) and the {worst} needs the most work ({wp}%).',
        'debrief.sum_start_with' => 'Start with the {name} — it cost you the most marks.',
        'debrief.sum_nothing_weak' => 'Nothing stood out as weak, so a harder or longer exam is a good next test.',
        'debrief.sum_flagged' => 'The session recorded {count} integrity event{s}, so this result is marked for review.',

        // ---- Quizmaster (offline templates) ------------------------------
        'mcq.function' => 'Which part of the {organ} does this job: "{clue}"',
        'mcq.job' => 'What is the main job of the {name}?',
        'mcq.ta_term' => 'Which structure has the Terminologia Anatomica name "{ta}"?',
        'mcq.location' => 'Which part of the {organ} is found here: "{clue}"',
        'mcq.membership' => 'Which of these structures is part of the {organ}?',
        'mcq.explain_fact' => 'The {name}: {text}',
        'mcq.explain_ta' => '{ta} is the international anatomical name for the {name}.',
        'mcq.explain_location' => 'The {name} sits here: {text}',
        'mcq.explain_membership' => 'The {name} belongs to the {organ}.',
        'mcq.redacted' => 'this structure',
        'practice.none' => 'There are not enough published structures or questions for this organ to build a practice set yet.',
        'practice.structure_mismatch' => 'That structure is not part of this organ.',

        // ---- Agents ------------------------------------------------------
        'agent.tutor.name' => 'Tutor',
        'agent.tutor.role' => 'Explains what you are looking at',
        'agent.tutor.description' => 'Answers questions about the organ or structure you have selected, explains it step by step, and gives hints on quiz questions without giving the answer away.',
        'agent.quizmaster.name' => 'Quizmaster',
        'agent.quizmaster.role' => 'Writes practice questions for you',
        'agent.quizmaster.description' => 'Builds a fresh set of multiple-choice questions on an organ or a single structure, checks every one has exactly one right answer, and turns them into a practice session.',
        'agent.study-coach.name' => 'Study Coach',
        'agent.study-coach.role' => 'Plans what to study next',
        'agent.study-coach.description' => 'Reads your mastery and your weakest structures, then lays out a short plan: which lesson to take, what to explore on the model, and when to review or test yourself.',
        'agent.examiner.name' => 'Examiner',
        'agent.examiner.role' => 'Debriefs your exam results',
        'agent.examiner.description' => 'After an exam, sums up what went well, what to focus on, and the next steps that will move your score the most.',
    ];

    private const BN = [
        // ---- Offline tutor: structures -----------------------------------
        'tutor.in_short' => '**সংক্ষেপে:** {text}',
        'tutor.where_it_is' => '**কোথায় থাকে:** {text}',
        'tutor.how_connects' => '**কীভাবে যুক্ত:** {text}।',
        'tutor.name_lead' => '{name|of} আন্তর্জাতিক শারীরস্থানিক নাম (Terminologia Anatomica) হলো **{ta}** — ভাষা যা-ই হোক, সারা বিশ্বের শারীরস্থানবিদেরা এই নামটিই ব্যবহার করেন।',
        'tutor.what_it_does' => '**কী কাজ করে:** {text}',
        'tutor.notes_silent' => '{name|of} সংরক্ষিত নোটে এ বিষয়ে সরাসরি কিছু বলা নেই। নোটে যা আছে, তা হলো:',
        'tutor.bullet_function' => '- **কাজ:** {text}',
        'tutor.bullet_location' => '- **অবস্থান:** {text}',
        'tutor.bullet_connections' => '- **সংযোগ:** {text}',
        'tutor.compare_empty' => '**{name|of} সঙ্গে তুলনা:** দুটির পার্থক্য দেখতে মডেলে সেটিও নির্বাচন করুন।',
        'tutor.compare' => '**{name|of} সঙ্গে তুলনা:** {text}',
        'tutor.its_job' => 'এর কাজ: {text}',
        'tutor.explain_does' => '- **কী কাজ করে:** {text}',
        'tutor.explain_where' => '- **কোথায় থাকে:** {text}',
        'tutor.explain_connects' => '- **কীভাবে যুক্ত:** {text}',
        'tutor.explain_part_of' => '- **যে অঙ্গের অংশ:** {organ}',
        'tutor.hint_where' => '**ইঙ্গিত:** আগে দেখুন এটি কোথায় থাকে — {text}',
        'tutor.hint_shape' => '**ইঙ্গিত:** মডেলে {name|of} আকার আর অবস্থান দেখে শুরু করুন।',
        'tutor.hint_neighbours' => 'এবার এর প্রতিবেশীদের দেখুন: {names}। এদের মাঝখানে থাকা থেকে এর কাজ সম্পর্কে কী বোঝা যায়?',
        'tutor.hint_job' => 'নিজের কাজ ভালোভাবে করতে {name|of} গঠন কেমন হওয়া দরকার বলে আপনার মনে হয়?',
        'tutor.mistake' => '*সম্প্রতি আপনি এই জায়গাটিকে {name|ofb} সঙ্গে গুলিয়ে ফেলেছিলেন — মডেলে দুটি মিলিয়ে দেখুন।*',
        'tutor.from_reference' => '**কোর্সের রেফারেন্স থেকে:** {text}',
        'tutor.rel_flows_into' => 'এখান থেকে প্রবাহ যায় {name|inb}',
        'tutor.rel_part_of' => 'এটি {name|ofb} অংশ',
        'tutor.rel_counterpart' => 'এটি {name|ofb} প্রতিরূপ',
        'tutor.rel_next_to' => 'এটি {name|ofb} পাশে থাকে',

        // ---- Offline tutor: organs ---------------------------------------
        'tutor.part_that_does' => '**যে অংশ এই কাজ করে: {name}।** {text}',
        'tutor.parts_that_do' => '**যে অংশগুলো এই কাজ করে:**',
        'tutor.why_medical' => '**চিকিৎসাবিজ্ঞানে কেন গুরুত্বপূর্ণ:** {text}',
        'tutor.parts_to_explore' => '- **ঘুরে দেখার মতো অংশ:** {list}',
        'tutor.did_you_know' => '**জানেন কি?** {text}',
        'tutor.organ_hint_empty' => '**ইঙ্গিত:** আগে {organ|of} কাজের কথা ভাবুন — এতে কী ঢোকে, আর কী বেরিয়ে যায়? এর আকার আর গঠনের সবকিছু সেখান থেকেই বোঝা যায়।',
        'tutor.organ_hint' => "**ইঙ্গিত:** {organ|of} {count}টি অংশ আপনি নির্বাচন করতে পারেন, যেমন {names}।\n\nএকটি বেছে নিয়ে দুটি প্রশ্ন করুন: এটি কী কাজ করে, আর এটি কীসের সঙ্গে যুক্ত?",

        // ---- Offline tutor: the organ's story ----------------------------
        'tutor.story_communication' => '**{organ} শরীরের অন্য অংশের সঙ্গে যেভাবে যোগাযোগ করে** — তার নিজের ভাষায়:',
        'tutor.story_communication_with' => '**{organ} আর {partner} যেভাবে যোগাযোগ করে** — {organ|of} নিজের ভাষায়:',
        'tutor.story_harms' => '**যেসব জিনিস {organ|of} ক্ষতি করে**',
        'tutor.story_harms_conditions' => '*দীর্ঘদিন ধরে চললে এগুলো থেকে যেসব রোগ হতে পারে: {list}।*',
        'tutor.story_needs' => '**সুস্থ থাকতে {organ|of} যা দরকার**',
        'tutor.story_works' => '**{organ} কীভাবে কাজ করে**',
        'tutor.story_conditions' => '**{organ|of} কয়েকটি সাধারণ রোগ**',
        'tutor.story_conditions_note' => '*অন্বেষণ পাতায় প্রতিটি রোগ সুস্থ অঙ্গের পাশে দেখানো হয় — ছবিটি উদাহরণমাত্র। এখানে শরীর কীভাবে কাজ করে তা বোঝানো হয়; নিজের স্বাস্থ্য নিয়ে প্রশ্ন থাকলে চিকিৎসকের সঙ্গে কথা বলুন।*',
        'tutor.channel_nerve' => 'স্নায়ুর মাধ্যমে',
        'tutor.channel_hormone' => 'হরমোনের মাধ্যমে',
        'tutor.channel_blood' => 'রক্তের মাধ্যমে',
        'tutor.channel_lymph' => 'লসিকার মাধ্যমে',
        'tutor.channel_mechanical' => 'সরাসরি চাপ ও নড়াচড়ায়',

        // ---- Quiz hints --------------------------------------------------
        'tutor.quiz_authored' => '**ইঙ্গিত:** {hint}',
        'tutor.quiz_slow' => '**ইঙ্গিত:** একটু থামুন, আর প্রশ্নের যে শব্দগুলো আসল কথাটি বলছে সেগুলো খুঁজে বের করুন।',
        'tutor.quiz_keywords' => 'এখানে মূল শব্দগুলো হলো {words}।',
        'tutor.quiz_mcq_1' => '- প্রতিটি বিকল্পের বেলায় মনে করুন সেটি কী কাজ করে আর কোথায় থাকে।',
        'tutor.quiz_mcq_2' => '- যে বিকল্প অন্য অঙ্গের অংশ বা অন্য কাজ করে, সেটি বাদ দিন।',
        'tutor.quiz_spatial_1' => '- মডেলটি ঘুরিয়ে আগে অবস্থান দেখুন: ওপরে না নিচে, সামনে না পেছনে, বামে না ডানে।',
        'tutor.quiz_spatial_2' => '- তারপর প্রতিবেশীদের মিলিয়ে দেখুন — সঠিক অংশটি প্রশ্নে যেসব অংশের ইঙ্গিত আছে, তাদের পাশেই থাকে।',
        'tutor.quiz_short_1' => '- অল্প কথায় উত্তর দিন; জানা থাকলে শারীরস্থানিক নামটি লিখুন।',
        'tutor.quiz_short_2' => '- আগে ভাবুন অংশটি কী কাজ করে, তারপর তার নাম বলুন।',
        'tutor.quiz_careful' => 'সাবধান — সম্প্রতি আপনি ভুল করে **{name}** বেছে নিয়েছিলেন। প্রশ্নে সত্যিই সেটির কথা বলা হচ্ছে কি না, যাচাই করে নিন।',
        'tutor.quiz_rule_out' => 'বাকিগুলো বাদ দেওয়ার পর কোন বিকল্পটি সবচেয়ে মানানসই?',
        'tutor.quiz_fits' => '{word|ofb} সঙ্গে কোন বিকল্পটি সবচেয়ে ভালো মেলে?',

        // ---- No subject --------------------------------------------------
        'tutor.select_more' => 'অন্বেষণ পাতায় একটি অঙ্গ বা অংশ নির্বাচন করুন, তাহলে আরও বিস্তারিত বলতে পারব।',
        'tutor.no_match' => 'প্রশ্নটি কোর্সের নোটের কোনো অংশের সঙ্গে মেলাতে পারিনি।',
        'tutor.try_selecting_example' => 'অন্বেষণ পাতায় একটি অঙ্গ বা অংশ নির্বাচন করে দেখুন, অথবা কোনো অংশের নাম ধরে প্রশ্ন করুন — যেমন, **{example}**',
        'tutor.try_selecting' => 'অন্বেষণ পাতায় একটি অঙ্গ বা অংশ নির্বাচন করে দেখুন, অথবা কোনো অংশের নাম ধরে প্রশ্ন করুন।',

        // ---- Follow-up chips ---------------------------------------------
        'follow.what_does' => '{name} কী কাজ করে?',
        'follow.where_is' => '{name} কোথায় থাকে?',
        'follow.where_are' => '{name} কোথায় থাকে?',
        'follow.connected' => '{name} কীসের সঙ্গে যুক্ত?',
        'follow.communicate' => '{organ} অন্য অঙ্গের সঙ্গে কীভাবে যোগাযোগ করে?',
        'follow.harms' => 'কী কী জিনিস {organ|of} ক্ষতি করে?',
        'follow.needs' => 'সুস্থ থাকতে {organ|of} কী দরকার?',
        'follow.works' => '{organ} কীভাবে কাজ করে?',
        'follow.conditions' => '{organ|of} কী কী রোগ হতে পারে?',

        // ---- The tutor service -------------------------------------------
        'service.q_hint_quiz' => 'এই কুইজ প্রশ্নের জন্য একটি ইঙ্গিত দিন।',
        'service.q_explain' => '{subject} ব্যাখ্যা করুন।',
        'service.q_hint' => '{subject} সম্পর্কে একটি ইঙ্গিত দিন।',
        'service.q_ask' => '{subject} সম্পর্কে বলুন।',
        'service.this_structure' => 'এই অংশটি',
        'service.note_curated' => 'কোনো সূচিবদ্ধ উৎসের সঙ্গে প্রশ্নটি মেলেনি, তাই এই উত্তর {name|of} সংরক্ষিত নোট আর প্রতিষ্ঠিত শারীরস্থানের ওপর ভিত্তি করে লেখা।',
        'service.note_general' => 'কোনো সূচিবদ্ধ উৎসের সঙ্গে প্রশ্নটি মেলেনি, তাই এই উত্তর কোনো নির্দিষ্ট দলিল থেকে নয়, প্রতিষ্ঠিত শারীরস্থান থেকে লেখা।',
        'service.note_offline' => 'এই উত্তরটি কোর্সের নিজস্ব সংরক্ষিত নোট থেকে সাজানো।',
        'validator.fallback' => 'প্রশ্নটির উত্তর এভাবে দিতে পারছি না। আমি বোঝাতে পারি কোনো অংশ কীভাবে কাজ করে, কী কাজ করে, আর চারপাশের অঙ্গের সঙ্গে কীভাবে মিলে থাকে — আপনার নির্বাচিত অংশটি নিয়ে প্রশ্ন করুন, আর প্রশ্নটি কারও নিজের স্বাস্থ্য নিয়ে নয়, শরীর কীভাবে কাজ করে তা নিয়ে রাখুন।',

        // ---- Study Coach -------------------------------------------------
        'coach.reason' => '{attempts} বারের মধ্যে {correct} বার সঠিক উত্তর',
        'coach.reason_hinted' => ', তার মধ্যে {hinted} বার ইঙ্গিত নিয়ে।',
        'coach.reason_end' => '।',
        'coach.organ_reason' => 'দক্ষতা {score}%, যা {target}% লক্ষ্যমাত্রার নিচে।',
        'coach.lesson_detail' => '{organ} নিয়ে একটি ধাপে ধাপে পাঠ — সবচেয়ে দুর্বল জায়গাটি মজবুত করার সবচেয়ে দ্রুত উপায়।',
        'coach.recommended_detail' => '{organ} নিয়ে আপনার অগ্রগতি দেখে এটি সুপারিশ করা হয়েছে।',
        'coach.revisit_title' => '{name} আবার দেখুন',
        'coach.revisit_detail' => '{organ|of} মডেলে এটি খুঁজে বের করুন, তারপর পড়ুন এটি কী কাজ করে আর কীসের সঙ্গে যুক্ত।',
        'coach.explore_title' => '{organ} ঘুরে দেখুন',
        'coach.explore_detail' => 'মডেলটি ঘুরিয়ে প্রতিটি অংশ নির্বাচন করুন, আর জেনে নিন তার নাম, কাজ ও অবস্থান।',
        'coach.review_title' => 'ফ্ল্যাশকার্ড পুনরালোচনা করুন',
        'coach.review_detail' => 'কয়েক মিনিটের নিয়মিত পুনরালোচনায় আজ যা শুধরে নিয়েছেন, তা মনে গেঁথে যায়।',
        'coach.exam_title' => 'একটি অনুশীলন পরীক্ষায় নিজেকে যাচাই করুন',
        'coach.exam_detail' => 'ছোট একটি অনুশীলন সেশনেই বোঝা যাবে আপনি কোথায় আছেন।',
        'coach.exam_detail_organ' => '{organ} আছে এমন একটি ছোট অনুশীলন সেশন দিন, আর দেখুন কতটা এগিয়েছেন।',
        'coach.summary_new' => 'আপনি সবে শুরু করেছেন, তাই এই পরিকল্পনা আগে একটি ভিত তৈরি করবে: প্রথমে “{first}”, তারপর একটি ছোট অনুশীলন পরীক্ষা দিয়ে দেখুন আপনি কোথায় আছেন।',
        'coach.summary_weak' => 'এই মুহূর্তে আপনার সবচেয়ে দুর্বল জায়গা {name}, দক্ষতা {percent}%{others}। শুরু করুন “{first}” দিয়ে, তারপর একটি অনুশীলন পরীক্ষায় নিজেকে যাচাই করুন।',
        'coach.summary_others' => '; এরপর আছে {list}',
        'coach.default_first' => 'একটি অঙ্গ ঘুরে দেখা',

        // ---- Examiner ----------------------------------------------------
        'debrief.default_title' => 'এই পরীক্ষা',
        'debrief.strength_organ' => '{name}: {total}টির মধ্যে {correct}টি সঠিক ({percent}%)',
        'debrief.passed_with' => 'আপনি {percent}% নম্বর পেয়ে উত্তীর্ণ হয়েছেন',
        'debrief.best_area' => 'আপনার সবচেয়ে ভালো জায়গা ছিল {name} ({percent}%)',
        'debrief.focus_missed' => '{name}: {missed} বার ভুল',
        'debrief.next_revisit' => 'মডেলে {name} আবার দেখুন',
        'debrief.next_lesson' => '“{title}” পাঠটি নিন',
        'debrief.next_explore' => '{name} ঘুরে দেখুন',
        'debrief.next_flashcards' => 'যেসব অংশে ভুল হয়েছে, সেগুলো ফ্ল্যাশকার্ডে পুনরালোচনা করুন',
        'debrief.next_exam' => 'আরেকটি অনুশীলন পরীক্ষা দিন',
        'debrief.sum_passed' => 'এই সেশনে আপনি {percent}% নম্বর পেয়ে উত্তীর্ণ হয়েছেন (পাস নম্বর {pass}%)।',
        'debrief.sum_failed' => 'এই সেশনে আপনি পেয়েছেন {percent}%, যা পাস নম্বর {pass}%-এর চেয়ে {gap} পয়েন্ট কম।',
        'debrief.sum_best_worst' => 'আপনার সবচেয়ে ভালো জায়গা ছিল {best} ({bp}%), আর সবচেয়ে বেশি অনুশীলন দরকার {worst|of} অংশে ({wp}%)।',
        'debrief.sum_start_with' => 'শুরু করুন {name} দিয়ে — এখানেই সবচেয়ে বেশি নম্বর কাটা গেছে।',
        'debrief.sum_nothing_weak' => 'কোনো জায়গা আলাদা করে দুর্বল মনে হয়নি, তাই এরপর একটু কঠিন বা দীর্ঘ পরীক্ষা দেওয়াই ভালো।',
        'debrief.sum_flagged' => 'এই সেশনে সততা-বিষয়ক {count}টি ঘটনা রেকর্ড হয়েছে, তাই ফলাফলটি পর্যালোচনার জন্য চিহ্নিত করা হয়েছে।',

        // ---- Quizmaster (offline templates) ------------------------------
        'mcq.function' => '{organ|of} কোন অংশটি এই কাজ করে: “{clue}”',
        'mcq.job' => '{name|of} প্রধান কাজ কী?',
        'mcq.ta_term' => 'কোন অংশের আন্তর্জাতিক শারীরস্থানিক নাম (Terminologia Anatomica) “{ta}”?',
        'mcq.location' => '{organ|of} কোন অংশটি এখানে থাকে: “{clue}”',
        'mcq.membership' => 'নিচের কোনটি {organ|of} অংশ?',
        'mcq.explain_fact' => '{name}: {text}',
        'mcq.explain_ta' => '{ta} হলো {name|of} আন্তর্জাতিক শারীরস্থানিক নাম।',
        'mcq.explain_location' => '{name} থাকে এখানে: {text}',
        'mcq.explain_membership' => '{name} হলো {organ|of} একটি অংশ।',
        'mcq.redacted' => 'এই অংশটি',
        'practice.structure_mismatch' => 'এই অংশটি এই অঙ্গের অংশ নয়।',
        'practice.none' => 'এই অঙ্গের জন্য এখনো যথেষ্ট প্রকাশিত অংশ বা প্রশ্ন নেই, তাই অনুশীলনের সেট তৈরি করা গেল না।',

        // ---- Agents ------------------------------------------------------
        'agent.tutor.name' => 'টিউটর',
        'agent.tutor.role' => 'আপনি যা দেখছেন, তা বুঝিয়ে দেয়',
        'agent.tutor.description' => 'আপনার নির্বাচিত অঙ্গ বা অংশ নিয়ে প্রশ্নের উত্তর দেয়, ধাপে ধাপে ব্যাখ্যা করে, আর কুইজের প্রশ্নে উত্তর বলে না দিয়ে ইঙ্গিত দেয়।',
        'agent.quizmaster.name' => 'কুইজমাস্টার',
        'agent.quizmaster.role' => 'আপনার জন্য অনুশীলনের প্রশ্ন লেখে',
        'agent.quizmaster.description' => 'কোনো অঙ্গ বা একটি নির্দিষ্ট অংশ নিয়ে নতুন বহুনির্বাচনি প্রশ্ন তৈরি করে, প্রতিটিতে ঠিক একটিই সঠিক উত্তর আছে কি না যাচাই করে, তারপর সেগুলো দিয়ে একটি অনুশীলন সেশন সাজায়।',
        'agent.study-coach.name' => 'স্টাডি কোচ',
        'agent.study-coach.role' => 'এরপর কী পড়বেন, তার পরিকল্পনা করে',
        'agent.study-coach.description' => 'আপনার দক্ষতা আর সবচেয়ে দুর্বল অংশগুলো দেখে ছোট একটি পরিকল্পনা সাজায়: কোন পাঠ নেবেন, মডেলে কী ঘুরে দেখবেন, আর কখন পুনরালোচনা করবেন বা নিজেকে যাচাই করবেন।',
        'agent.examiner.name' => 'পরীক্ষক',
        'agent.examiner.role' => 'পরীক্ষার ফলাফল বুঝিয়ে বলে',
        'agent.examiner.description' => 'পরীক্ষার পর কোথায় ভালো করেছেন, কোথায় মনোযোগ দরকার, আর কোন পরের ধাপগুলো আপনার নম্বর সবচেয়ে বেশি বাড়াবে — তা গুছিয়ে বলে।',
    ];

    /**
     * One phrase in one locale; an unknown locale reads as English, and a
     * Bangla gap falls back to the English phrase.
     *
     * @param  array<string, string|int|float>  $params
     */
    public static function text(string $key, string $locale, array $params = []): string
    {
        $bangla = self::isBangla($locale);
        $template = ($bangla ? self::BN[$key] ?? null : null) ?? self::EN[$key] ?? $key;

        return (string) preg_replace_callback(
            '/\{([a-z_]+)(?:\|([a-z]+))?\}/',
            static function (array $match) use ($params, $bangla): string {
                if (! array_key_exists($match[1], $params)) {
                    return $match[0];
                }

                $value = (string) $params[$match[1]];

                if ($bangla) {
                    $value = BanglaText::digits($value);
                }

                return match ($bangla ? ($match[2] ?? '') : '') {
                    'of' => BanglaText::genitive($value),
                    'ofb' => "**{$value}**".BanglaText::genitiveSuffix($value),
                    'in' => $value.BanglaText::locativeSuffix($value),
                    'inb' => "**{$value}**".BanglaText::locativeSuffix($value),
                    default => ($match[2] ?? '') === 'ofb' || ($match[2] ?? '') === 'inb' ? "**{$value}**" : $value,
                };
            },
            $template,
        );
    }

    /** True for `bn` and its regional tags (bn-BD, bn_IN). */
    public static function isBangla(string $locale): bool
    {
        return str_starts_with(strtolower($locale), 'bn');
    }

    /**
     * "a, b and c" / "ক, খ ও গ".
     *
     * @param  list<string>  $items
     */
    public static function list(array $items, string $locale): string
    {
        if (self::isBangla($locale)) {
            return BanglaText::list($items);
        }

        if (count($items) < 2) {
            return $items[0] ?? '';
        }

        return implode(', ', array_slice($items, 0, -1)).' and '.$items[count($items) - 1];
    }

    /** Sentence end in the locale: "." or "।". */
    public static function stop(string $locale): string
    {
        return self::isBangla($locale) ? '।' : '.';
    }
}
