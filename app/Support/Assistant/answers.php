<?php

// Fixed answers of the chat assistant, ported from the original system's ai_engine/assistant.py.
// Each intent: answer, suggestions (follow-up questions) and an optional action [label, route name].
// **bold** is Markdown-style emphasis; the chat page turns it into <strong>.

return [
    'thanks' => [
        'answer' => 'You are welcome. Thank you for being willing to help others through blood donation.',
        'suggestions' => ['When is the next blood drive?', 'Am I eligible to donate?', 'Who can receive my blood type?'],
    ],

    'donation_process' => [
        'answer' => "The entire blood donation process takes about 35 to 45 minutes, divided into 4 clear steps:\n\n"
            ."1. **Registration & Health History** (~10 mins): Verify your donor ID and complete a brief confidential health screening form.\n"
            ."2. **Mini-Physical Check** (~5 mins): Clinic staff check your temperature, blood pressure, pulse, and a quick fingerstick drop to verify your hemoglobin (iron) level.\n"
            ."3. **Blood Collection** (~8-10 mins): You relax in a reclining donor chair while a sterile, single-use needle collects one unit (~450 mL) of whole blood.\n"
            .'4. **Refreshment & Rest** (~10-15 mins): Rest in the recovery lounge with complimentary juice, water, and snacks to recharge before continuing your day.',
        'suggestions' => ['Does the needle hurt?', 'How should I prepare?', 'What is aftercare like?'],
        'action' => ['Schedule Donation', 'appointments.index'],
    ],

    'menstruation' => [
        'answer' => 'Yes, you can safely donate blood while on your menstrual period, provided you feel well and are not experiencing severe cramps, pain, or dizziness. '
            .'Clinic staff will check your hemoglobin (iron) level with a quick fingerstick before you donate to ensure it is in the safe range (at least 12.5 g/dL).',
        'suggestions' => ['How to boost iron levels?', 'Am I eligible to donate?', 'How should I prepare for donation?'],
    ],

    'dental_procedure' => [
        'answer' => 'For routine dental cleaning or minor fillings, you only need to wait 24 hours before donating blood. '
            .'If you had a tooth extraction, root canal, or oral surgery, please wait at least 3 to 7 days until the gum has completely healed, any bleeding has stopped, and any antibiotic medication has been completed.',
        'suggestions' => ['What medications affect donation?', 'Am I eligible to donate?', 'When is the next blood drive?'],
    ],

    'preparation' => [
        'answer' => 'Before donating, get a full night of sleep, eat a balanced meal, and drink extra water. '
            .'Avoid fatty food and alcohol beforehand, and bring a valid ID to your appointment.',
        'suggestions' => ['Do I need to fast?', 'Can I drink coffee beforehand?', 'Does it hurt to donate?'],
        'action' => ['Schedule Appointment', 'appointments.index'],
    ],

    'pain_concern' => [
        'answer' => 'Most donors describe it as a quick pinch when the needle goes in, similar to a routine blood test, '
            .'and it eases within a few seconds. The donation itself typically takes eight to ten minutes and the clinic staff will '
            .'check on you throughout.',
        'suggestions' => ['How should I prepare for donation?', 'What happens during donation?', 'What is aftercare like?'],
    ],

    'after_care' => [
        'answer' => 'After donating, rest for a few minutes at the clinic, keep the bandage on for a few hours, and drink extra fluids '
            .'for the rest of the day. Avoid heavy lifting or strenuous exercise with that arm until the next day, and if you feel '
            .'lightheaded, sit or lie down and let clinic staff know.',
        'suggestions' => ['How often can I donate?', 'Can I drink alcohol afterwards?', 'How many lives does one donation help?'],
    ],

    'safety' => [
        'answer' => 'Donating blood is safe for eligible donors. All equipment used is sterile and single use, and clinic staff screen '
            .'every donor beforehand to confirm it is safe for them specifically. Mild effects like slight tiredness or bruising at '
            .'the needle site are the most common, and they usually pass quickly.',
        'suggestions' => ['Am I eligible to donate?', 'What happens during donation?', 'Any myths about donating blood?'],
    ],

    'myths' => [
        'answer' => 'A common myth is that donating blood weakens you long term, but a healthy eligible donor recovers fully within a day '
            .'or two. Another is that donating is only for certain blood types, but every blood type is needed since patients need '
            .'matching types across the board. Donating also does not increase your risk of infection, since all equipment is sterile '
            .'and used once.',
        'suggestions' => ['Is donating safe?', 'How many lives can one donation save?', 'Am I eligible to donate?'],
    ],

    'impact' => [
        'answer' => 'A single donation can be separated into red cells, plasma, and platelets, which means one donation can help up to '
            .'three different patients. Someone needs blood roughly every two minutes, so regular donors make a real, ongoing difference.',
        'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'How should I prepare?'],
        'action' => ['Become a Life Saver', 'appointments.index'],
    ],

    'walk_in' => [
        'answer' => 'Booking an appointment through your dashboard is recommended so the clinic can prepare enough supplies and staff, '
            .'but you are welcome to check with the clinic directly about walk-in availability on a given day.',
        'suggestions' => ['Where is the Campus Clinic?', 'What are clinic hours?', 'When is the next blood drive?'],
        'action' => ['Book Appointment', 'appointments.index'],
    ],

    'donation_types' => [
        'answer' => 'This clinic currently collects whole blood donations, which is the standard donation most people are familiar with, '
            .'typically around 450 milliliters collected in eight to ten minutes. Whole blood can later be separated into red cells, '
            .'plasma, and platelets, so one donation can still help more than one patient.',
        'suggestions' => ['How many lives does one donation help?', 'What is the donation process?', 'Am I eligible to donate?'],
    ],

    'minor_consent' => [
        'answer' => 'Donors must be at least 18 years old at this clinic, with no exceptions for parental or guardian consent - '
            ."this system does not have a process for donors under 18, regardless of consent. If you're not yet 18, you're "
            .'welcome to register an account now and come back to donate once you turn 18, or ask clinic staff about other '
            .'ways to get involved with the blood drive in the meantime.',
        'suggestions' => ['What are the age and weight limits?', 'When is the next blood drive?', 'Why donate blood?'],
    ],

    'directed_donation' => [
        'answer' => 'Donating for a specific patient, sometimes called directed donation, may be possible depending on blood type '
            ."compatibility and the clinic's current process. Please contact clinic staff directly to arrange this, since it usually "
            ."needs coordination with the patient's medical team.",
        'suggestions' => ['What is my blood type compatible with?', 'Where is the clinic located?', 'What are clinic hours?'],
        'action' => ['Contact Clinic', 'contact.create'],
    ],

    'vaccination' => [
        'answer' => 'Most vaccines only require a short waiting period before donating, often just a few days, though it can vary by vaccine. '
            .'Let clinic staff know what vaccine you received and when when you arrive, and they will confirm whether you can donate that day.',
        'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'How should I prepare?'],
    ],

    'cost' => [
        'answer' => 'Donating blood at this clinic is free. There is no cost to register as a donor or to donate.',
        'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'How do I prepare?'],
        'action' => ['Register to Donate', 'appointments.index'],
    ],

    'universal_facts' => [
        'answer' => 'O negative is the universal donor, it can give blood to any type. '
            .'AB positive is the universal recipient, it can receive blood from any type.',
        'suggestions' => ['What can my blood type receive from?', 'Can O+ give to A-?', 'Am I eligible to donate?'],
    ],

    // Used when no intent matched (or the intent is not answered yet).
    'general' => [
        'answer' => 'I can help with donation eligibility, blood type compatibility, donation frequency, preparation tips, what to expect during and after donating, common myths, illness or medication questions, tattoos or piercings, recent travel or vaccines, pregnancy, health conditions like anemia or blood pressure, donating for a specific patient, cost, clinic hours, and blood drive schedules. Could you rephrase your question around one of those topics?',
        'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'Can O+ give to A-?', 'How should I prepare?'],
    ],
];
