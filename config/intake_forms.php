<?php

/*
|--------------------------------------------------------------------------
| Intake forms (Nurse Intake / Psychology Intake / Counsellor Note)
|--------------------------------------------------------------------------
| Each form is described here field by field, taken from the clinic's
| paper PDFs. The views (form / view / print / PDF) are built from this
| list, so a field added here shows up everywhere automatically.
|
| Field types:
|   section   - heading                    ['type'=>'section','label'=>..]
|   text, number, date, time, textarea     ['name','label','col'(1-12),'suffix','prefill'=>patients column]
|   radio     - one choice                 ['options'=>[..]]
|   checkbox  - many choices (array)       ['options'=>[..]]
|   grid      - fixed rows x columns       ['rows'=>[..],'columns'=>[key=>[label,type(text|yesno|select),options]]]
|   repeater  - add / remove rows          ['columns'=>[..],'min'=>n]
*/

$yesNo = ['Yes', 'No'];

return [

    /* =====================================================================
     | NURSING INTAKE FORM
     * ===================================================================== */
    'nurse-intake' => [
        'title'       => 'Nursing Intake Form',
        'menu'        => 'Nurse Intake',
        'icon'        => 'fa-solid fa-user-nurse',
        'staff_label' => 'Duty Nurse',
        'fields'      => [
            ['type' => 'section', 'label' => 'Admission details'],
            ['type' => 'text', 'name' => 'ip_number', 'label' => 'IP Number', 'col' => 3, 'prefill' => 'ip_number'],
            ['type' => 'date', 'name' => 'date_of_admission', 'label' => 'Date of Admission', 'col' => 3, 'prefill' => 'date_of_admission'],
            ['type' => 'time', 'name' => 'time_of_admission', 'label' => 'Time of Admission', 'col' => 3, 'prefill' => 'time_of_admission'],
            ['type' => 'text', 'name' => 'mode_of_admission', 'label' => 'Mode of Admission', 'col' => 3],
            ['type' => 'text', 'name' => 'name', 'label' => 'Name', 'col' => 6, 'prefill' => 'name'],
            ['type' => 'number', 'name' => 'age', 'label' => 'Age', 'col' => 2, 'suffix' => 'Yrs', 'prefill' => 'age'],
            ['type' => 'date', 'name' => 'date_of_birth', 'label' => 'Date of Birth', 'col' => 4, 'prefill' => 'date_of_birth'],
            ['type' => 'text', 'name' => 'treatment_for', 'label' => 'Treatment for', 'col' => 6, 'prefill' => 'patient_case'],
            ['type' => 'text', 'name' => 'marital_status', 'label' => 'Marital Status', 'col' => 6, 'prefill' => 'marital_status'],
            ['type' => 'text', 'name' => 'education', 'label' => 'Education', 'col' => 6],
            ['type' => 'text', 'name' => 'occupation', 'label' => 'Occupation', 'col' => 6, 'prefill' => 'occupation'],

            ['type' => 'section', 'label' => 'Vitals on admission'],
            ['type' => 'text', 'name' => 'bp', 'label' => 'BP', 'col' => 3, 'suffix' => 'mmHg'],
            ['type' => 'text', 'name' => 'cbg', 'label' => 'CBG', 'col' => 3, 'suffix' => 'mg/dL'],
            ['type' => 'text', 'name' => 'spo2', 'label' => 'SpO2', 'col' => 3, 'suffix' => '%'],
            ['type' => 'text', 'name' => 'pulse', 'label' => 'Pulse', 'col' => 3, 'suffix' => 'bts/min'],
            ['type' => 'text', 'name' => 'height', 'label' => 'Height', 'col' => 4, 'suffix' => 'cm'],
            ['type' => 'text', 'name' => 'weight', 'label' => 'Weight', 'col' => 4, 'suffix' => 'kg'],
            ['type' => 'text', 'name' => 'temperature', 'label' => 'Temperature', 'col' => 4, 'suffix' => '°F'],
            ['type' => 'textarea', 'name' => 'behaviour_on_admission', 'label' => 'Patient Behaviour on Admission', 'col' => 12, 'rows' => 2],

            ['type' => 'section', 'label' => 'Confirmation from family'],
            ['type' => 'text', 'name' => 'family_education', 'label' => 'Education', 'col' => 6],
            ['type' => 'text', 'name' => 'family_occupation', 'label' => 'Occupation', 'col' => 6],

            ['type' => 'section', 'label' => 'Identification & physical examination'],
            ['type' => 'text', 'name' => 'id_mark_1', 'label' => 'ID Mark 1', 'col' => 6],
            ['type' => 'text', 'name' => 'id_mark_2', 'label' => 'ID Mark 2', 'col' => 6],
            ['type' => 'textarea', 'name' => 'physical_examination', 'label' => 'Physical Examination / Anatomical Notation (Scar, Sutures, Tattoos, Needle Mark, Cut)', 'col' => 12, 'rows' => 3],

            ['type' => 'section', 'label' => 'Present physical symptoms'],
            ['type' => 'checkbox', 'name' => 'present_symptoms', 'label' => 'Symptoms', 'col' => 12, 'options' => [
                'Tremors', 'Nausea', 'Vomiting', 'Injuries', 'Tiredness', 'Body Pain', 'Abdomen Pain', 'Throat Pain',
                'Cough', 'Constipation', 'Rashes', 'Diarrhea', 'Fever', 'Allergy', 'Difficulty in Urinating',
            ]],
            ['type' => 'text', 'name' => 'symptoms_others', 'label' => 'Others', 'col' => 12],

            ['type' => 'section', 'label' => 'Past medical history'],
            ['type' => 'grid', 'name' => 'past_medical_history', 'label' => 'Past Illness', 'col' => 12,
                'rows' => ['Diabetes', 'Hypertension', 'Cardiac Problem', 'Allergy', 'Head Injury', 'Seizures', 'Asthma', 'Surgeries', 'Jaundice', 'Tuberculosis', 'Others'],
                'columns' => [
                    'status'    => ['label' => 'Yes / No', 'type' => 'yesno'],
                    'treatment' => ['label' => 'Treatment', 'type' => 'text'],
                ]],

            ['type' => 'section', 'label' => 'History of substance abuse'],
            ['type' => 'grid', 'name' => 'substance_history', 'label' => 'Name of Substance', 'col' => 12,
                'rows' => ['Alcohol', 'Smoking', 'Cannabis', 'Gudka / Hans / Cool Lips', 'Others'],
                'columns' => [
                    'last_usage' => ['label' => 'Last Usage', 'type' => 'text'],
                    'how_often'  => ['label' => 'Approximately How Often', 'type' => 'text'],
                    'quantity'   => ['label' => 'How much do you use in sitting', 'type' => 'text'],
                ]],

            ['type' => 'section', 'label' => 'History of present psychiatric illness'],
            ['type' => 'grid', 'name' => 'psychiatric_history', 'label' => 'Symptoms', 'col' => 12,
                'rows' => ['Sleep', 'Appetite', 'Personal Hygiene', 'Hearing Voices', 'Visual Hallucination', 'Suspiciousness', 'Grandiosity',
                    'Superstitious Belief', 'Harming Others', 'Fears / Phobias', 'Self Talk / Laugh', 'Depression', 'Suicidal Threatening', 'Suicidal Attempts'],
                'columns' => [
                    'patient' => ['label' => 'Patient', 'type' => 'text'],
                    'family'  => ['label' => 'Family', 'type' => 'text'],
                ]],

            ['type' => 'section', 'label' => 'History of past treatment for substance abuse / psychiatric illness'],
            ['type' => 'repeater', 'name' => 'past_treatment', 'label' => 'Past Treatment', 'col' => 12, 'min' => 4,
                'columns' => ['details' => ['label' => 'Details', 'type' => 'text']]],

            ['type' => 'section', 'label' => 'Family history'],
            ['type' => 'grid', 'name' => 'family_history', 'label' => 'Past Illness', 'col' => 12,
                'rows' => ['Diabetes', 'Hypertension', 'Substance Abuse', 'Psychiatric Illness', 'Others'],
                'columns' => [
                    'father'  => ['label' => 'Father', 'type' => 'yesno'],
                    'mother'  => ['label' => 'Mother', 'type' => 'yesno'],
                    'remarks' => ['label' => 'Remarks', 'type' => 'text'],
                ]],

            ['type' => 'section', 'label' => 'History collected from'],
            ['type' => 'text', 'name' => 'history_from_1', 'label' => '1.', 'col' => 6],
            ['type' => 'text', 'name' => 'history_from_2', 'label' => '2.', 'col' => 6],

            ['type' => 'section', 'label' => 'Advice & investigations'],
            ['type' => 'textarea', 'name' => 'gp_advice', 'label' => 'General Physician Advice', 'col' => 6, 'rows' => 5],
            ['type' => 'textarea', 'name' => 'psychiatrist_advice', 'label' => 'Psychiatrist Advice', 'col' => 6, 'rows' => 5],
            ['type' => 'checkbox', 'name' => 'investigations', 'label' => 'Investigation', 'col' => 12, 'options' => [
                'DAP', 'ECG', 'Free TFT', 'Sr.Electrolytes', 'Lipid Profile', 'HBA1C', 'Sr.Lithium',
                'X-Ray', 'USG Abdomen (Whole)', 'CT-Brain', 'MRI-Brain',
            ]],
            ['type' => 'text', 'name' => 'duty_nurse_name', 'label' => 'Duty Nurse Name', 'col' => 6],

            ['type' => 'section', 'label' => 'Nurse intake & doctor\'s progress'],
            ['type' => 'textarea', 'name' => 'nurse_intake_notes', 'label' => 'Nurse Intake', 'col' => 12, 'rows' => 4],
            ['type' => 'textarea', 'name' => 'doctors_progress', 'label' => 'Doctors Progress Sheet', 'col' => 12, 'rows' => 4],

            ['type' => 'section', 'label' => 'Vitals chart'],
            ['type' => 'repeater', 'name' => 'vitals_chart', 'label' => 'Vitals Chart', 'col' => 12, 'min' => 1,
                'columns' => [
                    'date'      => ['label' => 'Date', 'type' => 'date'],
                    'time'      => ['label' => 'Time', 'type' => 'time'],
                    'pulse'     => ['label' => 'Pulse / SpO2', 'type' => 'text'],
                    'bp'        => ['label' => 'BP', 'type' => 'text'],
                    'weight'    => ['label' => 'Weight', 'type' => 'text'],
                    'complaint' => ['label' => 'Complaint', 'type' => 'text'],
                    'sign'      => ['label' => 'Sign', 'type' => 'text'],
                ]],

            ['type' => 'section', 'label' => 'Medication chart'],
            ['type' => 'repeater', 'name' => 'medication_chart', 'label' => 'Medication Chart', 'col' => 12, 'min' => 1,
                'columns' => [
                    'medicine'  => ['label' => 'Name', 'type' => 'text'],
                    'dose'      => ['label' => 'Dose', 'type' => 'text'],
                    'frequency' => ['label' => 'Frequency / Timing', 'type' => 'text'],
                    'from'      => ['label' => 'From', 'type' => 'date'],
                    'to'        => ['label' => 'To', 'type' => 'date'],
                    'remarks'   => ['label' => 'Remarks', 'type' => 'text'],
                ]],
        ],
    ],

    /* =====================================================================
     | PSYCHOLOGIST INTAKE FORM
     * ===================================================================== */
    'psychology-intake' => [
        'title'       => 'Psychologist Intake Form',
        'menu'        => 'Psychology Intake',
        'icon'        => 'fa-solid fa-brain',
        'staff_label' => 'Psychologist',
        'fields'      => [
            ['type' => 'section', 'label' => 'Patient details'],
            ['type' => 'text', 'name' => 'name', 'label' => 'Name of Patient', 'col' => 6, 'prefill' => 'name'],
            ['type' => 'number', 'name' => 'age', 'label' => 'Age', 'col' => 2, 'prefill' => 'age'],
            ['type' => 'text', 'name' => 'sex', 'label' => 'Sex', 'col' => 2, 'prefill' => 'gender'],
            ['type' => 'date', 'name' => 'date_of_birth', 'label' => 'Date of Birth', 'col' => 2, 'prefill' => 'date_of_birth'],
            ['type' => 'text', 'name' => 'father_name', 'label' => 'Name of the Father', 'col' => 6],
            ['type' => 'text', 'name' => 'mother_tongue', 'label' => 'Mother Tongue', 'col' => 6],
            ['type' => 'text', 'name' => 'mother_name', 'label' => 'Name of the Mother', 'col' => 6],
            ['type' => 'text', 'name' => 'spouse_name', 'label' => 'Name of the Wife (if married)', 'col' => 6],
            ['type' => 'radio', 'name' => 'mode_of_admission', 'label' => 'Mode of Admission', 'col' => 6, 'options' => ['Self Motivated', 'Guardian Concerned']],
            ['type' => 'checkbox', 'name' => 'present_complaints', 'label' => 'Present Complaints', 'col' => 6, 'options' => ['Alcohol', 'Substance Abuse', 'Multiple', 'Psychiatry', 'Behavior']],
            ['type' => 'radio', 'name' => 'source_of_referral', 'label' => 'Source of Referral', 'col' => 6, 'options' => ['Direct', 'Private Practitioner', 'Other', 'Other Hospital']],
            ['type' => 'text', 'name' => 'referral_specify', 'label' => 'Specify', 'col' => 6, 'prefill' => 'referral_source'],
            ['type' => 'textarea', 'name' => 'provisional_diagnosis', 'label' => 'Provisional Diagnosis (Psychiatric & Medical)', 'col' => 9, 'rows' => 2],
            ['type' => 'date', 'name' => 'provisional_diagnosis_date', 'label' => 'Date', 'col' => 3],
            ['type' => 'text', 'name' => 'case_note_by', 'label' => 'Case Note Written By', 'col' => 6],
            ['type' => 'text', 'name' => 'discussed_with', 'label' => 'Discussed With', 'col' => 6],
            ['type' => 'text', 'name' => 'revised_diagnosis', 'label' => 'Revised Diagnosis', 'col' => 9],
            ['type' => 'date', 'name' => 'revised_diagnosis_date', 'label' => 'Date', 'col' => 3],

            ['type' => 'section', 'label' => 'Socio-demographic data'],
            ['type' => 'radio', 'name' => 'marital_status', 'label' => 'Marital Status', 'col' => 12, 'options' => ['Single', 'Married', 'Separated', 'Divorced', 'Deserted', 'Widowed', 'Remarried', 'Polygamous']],
            ['type' => 'radio', 'name' => 'religion', 'label' => 'Religion', 'col' => 8, 'options' => ['Hindu', 'Muslim', 'Christian', 'Other']],
            ['type' => 'text', 'name' => 'religion_other', 'label' => 'Other – Specify', 'col' => 4],
            ['type' => 'radio', 'name' => 'education', 'label' => 'Education (highest level completed)', 'col' => 12, 'options' => ['Nil', 'Primary', 'Secondary', 'Intermediate', 'Diploma', 'Graduate', 'Postgraduate', 'Other']],
            ['type' => 'text', 'name' => 'qualification', 'label' => 'Specify Qualification', 'col' => 12],
            ['type' => 'radio', 'name' => 'occupation', 'label' => 'Occupation', 'col' => 12, 'options' => ['Laborer', 'Farmer', 'Nonprofessional Service', 'Professional', 'Housewife', 'Student', 'Family Vocation / Craft', 'Retired', 'None', 'Other']],
            ['type' => 'text', 'name' => 'vocation', 'label' => 'Specify Vocation', 'col' => 12],
            ['type' => 'radio', 'name' => 'residence', 'label' => 'Residence', 'col' => 6, 'options' => ['Rural', 'Urban', 'Suburban']],
            ['type' => 'radio', 'name' => 'distance', 'label' => 'Distance', 'col' => 6, 'options' => ['Local', 'Upto 50 KM', '51-100 KM', '101-200 KM', 'Over 200 KM']],
            ['type' => 'radio', 'name' => 'family_type', 'label' => 'Family', 'col' => 8, 'options' => ['Nuclear', 'Extended', 'Living Alone', 'Living in Homes / Hostels']],
            ['type' => 'text', 'name' => 'family_type_specify', 'label' => 'Specify', 'col' => 4],
            ['type' => 'repeater', 'name' => 'family_members', 'label' => 'Family size & income sources (adult members apart from patient, starting from head of the family)', 'col' => 12, 'min' => 3,
                'columns' => [
                    'name'         => ['label' => 'Name of the Family Member', 'type' => 'text'],
                    'age'          => ['label' => 'Age', 'type' => 'text'],
                    'relationship' => ['label' => 'Relationship', 'type' => 'text'],
                    'occupation'   => ['label' => 'Occupation', 'type' => 'text'],
                ]],
            ['type' => 'number', 'name' => 'no_of_adults', 'label' => 'No of Adults', 'col' => 6],
            ['type' => 'number', 'name' => 'no_of_children', 'label' => 'No of Children below 15 years', 'col' => 6],
            ['type' => 'radio', 'name' => 'family_income', 'label' => 'Total family income from all sources per month', 'col' => 12, 'options' => ['Rs.10000 and Below', 'Rs.10001-20000', 'Rs.20001-50000', 'Rs.50001-100000', 'Rs.100001-500000', 'Rs.500001 above']],

            ['type' => 'section', 'label' => 'Informant\'s report'],
            ['type' => 'repeater', 'name' => 'informants', 'label' => 'Informants', 'col' => 12, 'min' => 3,
                'columns' => [
                    'name'         => ['label' => 'Name of the Informant', 'type' => 'text'],
                    'relationship' => ['label' => 'Relationship', 'type' => 'text'],
                    'reliability'  => ['label' => 'Reliability', 'type' => 'select', 'options' => ['Satisfactory', 'Unsatisfactory']],
                    'adequacy'     => ['label' => 'Adequacy', 'type' => 'select', 'options' => ['Adequate', 'Inadequate']],
                ]],
            ['type' => 'radio', 'name' => 'legal_compliance', 'label' => 'Legal Compliance (if any)', 'col' => 12, 'options' => $yesNo],
            ['type' => 'repeater', 'name' => 'legal_issues', 'label' => 'Legal issues', 'col' => 12, 'min' => 1,
                'columns' => [
                    'details' => ['label' => 'Details of Legal Issues & Duration', 'type' => 'text'],
                    'status'  => ['label' => 'Present Status', 'type' => 'text'],
                ]],

            ['type' => 'section', 'label' => 'Presenting complaints'],
            ['type' => 'repeater', 'name' => 'presenting_complaints', 'label' => 'Presenting Complaints', 'col' => 12, 'min' => 3,
                'columns' => [
                    'complaint' => ['label' => 'Presenting Complaints', 'type' => 'text'],
                    'duration'  => ['label' => 'Duration', 'type' => 'text'],
                ]],
            ['type' => 'textarea', 'name' => 'history_presenting_illness', 'label' => 'History of Presenting Illness', 'col' => 12, 'rows' => 6,
                'hint' => 'Nature of onset (abrupt / subacute / insidious / not known), precipitating events (physical, pharmacological & psychosocial), evolution and course of each symptom, perpetuating / limiting / modifying factors, impact on functional ability, relevant negative history, treatment received, its duration, response and side effects.'],
            ['type' => 'textarea', 'name' => 'negative_history', 'label' => 'Negative History of Patient and Duration', 'col' => 12, 'rows' => 4],
            ['type' => 'textarea', 'name' => 'stressors', 'label' => 'Stressors / Precipitating Factors over the year and prior to onset of illness', 'col' => 12, 'rows' => 4],
            ['type' => 'radio', 'name' => 'precipitating_factor', 'label' => 'Judgement as to presence of "precipitating" factor', 'col' => 12, 'options' => ['Present', 'Absent', 'Not Known']],

            ['type' => 'section', 'label' => 'Past illness'],
            ['type' => 'textarea', 'name' => 'past_psychiatric_illness', 'label' => 'Past Psychiatric Illness', 'col' => 12, 'rows' => 4,
                'hint' => 'Describe chronologically – past episodes and/or hospitalization; symptoms and signs; deficits; treatment received; response; compliance or reasons for poor compliance; probable diagnoses.'],
            ['type' => 'repeater', 'name' => 'past_psychiatric_table', 'label' => 'Past psychiatric illness – episodes', 'col' => 12, 'min' => 2,
                'columns' => [
                    'illness'   => ['label' => 'Past Psychiatric Illness', 'type' => 'text'],
                    'dates'     => ['label' => 'Date(s)', 'type' => 'text'],
                    'seen_by'   => ['label' => 'Seen by Whom?', 'type' => 'text'],
                    'treatment' => ['label' => 'What Treatment (Meds, ECT, Therapy)?', 'type' => 'text'],
                ]],
            ['type' => 'textarea', 'name' => 'past_psychiatric_details', 'label' => 'Specify if any details', 'col' => 12, 'rows' => 2],
            ['type' => 'text', 'name' => 'psychiatric_total_duration', 'label' => 'Total Duration of the Illness', 'col' => 6],
            ['type' => 'text', 'name' => 'episodes', 'label' => 'Number of Episodes / Exacerbations', 'col' => 6],
            ['type' => 'radio', 'name' => 'course_of_illness', 'label' => 'Course of the Illness', 'col' => 12, 'options' => ['Continuous', 'Episodic Remittent', 'Episodic with Progressive Deficit', 'Episodic with Stable Deficit', 'Incomplete Remission', 'Complete Remission']],
            ['type' => 'repeater', 'name' => 'past_physical_table', 'label' => 'Past Physical Illness', 'col' => 12, 'min' => 2,
                'columns' => [
                    'illness'     => ['label' => 'Past Physical Illness', 'type' => 'text'],
                    'dates'       => ['label' => 'Date', 'type' => 'text'],
                    'attended_by' => ['label' => 'Attended by Whom', 'type' => 'text'],
                    'treatment'   => ['label' => 'What Treatment', 'type' => 'text'],
                ]],
            ['type' => 'textarea', 'name' => 'past_physical_details', 'label' => 'Specify if any details', 'col' => 8, 'rows' => 2],
            ['type' => 'text', 'name' => 'physical_total_duration', 'label' => 'Total Duration of the Illness', 'col' => 4],

            ['type' => 'section', 'label' => 'Family history'],
            ['type' => 'textarea', 'name' => 'family_history', 'label' => 'Family History', 'col' => 12, 'rows' => 4,
                'hint' => 'Consanguinity between parents; for each first-degree relative (living or dead, age at death): education, occupation, personality, attitude towards patient and current state of health.'],
            ['type' => 'textarea', 'name' => 'family_tree_origin', 'label' => 'Family Tree (family of origin, up to three generations if possible)', 'col' => 12, 'rows' => 4],
            ['type' => 'radio', 'name' => 'family_mental_illness', 'label' => 'Family History of Mental Illness', 'col' => 12, 'options' => $yesNo],
            ['type' => 'repeater', 'name' => 'family_illness_table', 'label' => 'Family mental illness', 'col' => 12, 'min' => 2,
                'columns' => [
                    'relationship' => ['label' => 'Name of the Relationship', 'type' => 'text'],
                    'illness'      => ['label' => 'Type of Illness', 'type' => 'text'],
                    'status'       => ['label' => 'Present Status', 'type' => 'text'],
                ]],
            ['type' => 'textarea', 'name' => 'family_illness_details', 'label' => 'Specify if any details', 'col' => 12, 'rows' => 2],
            ['type' => 'textarea', 'name' => 'intra_familial', 'label' => 'Intra Familial Relationships', 'col' => 12, 'rows' => 3,
                'hint' => 'Nature of relationships – supporting or not; any separation, divorce, remarriage of parents, prolonged absence of parents; how the patient responded.'],

            ['type' => 'section', 'label' => 'Personal history'],
            ['type' => 'textarea', 'name' => 'personal_source', 'label' => 'Source, adequacy and reliability of information', 'col' => 12, 'rows' => 2],
            ['type' => 'textarea', 'name' => 'birth_development', 'label' => 'Birth and Early Development', 'col' => 12, 'rows' => 3, 'hint' => 'Birth order, nature of delivery and milestones.'],
            ['type' => 'textarea', 'name' => 'childhood_disorders', 'label' => 'Presence of Childhood Disorders', 'col' => 12, 'rows' => 3],
            ['type' => 'textarea', 'name' => 'home_atmosphere', 'label' => 'Home Atmosphere in Childhood and Adolescence', 'col' => 12, 'rows' => 3],
            ['type' => 'textarea', 'name' => 'scholastic', 'label' => 'Scholastic and Extra Curricular Activities', 'col' => 12, 'rows' => 3],
            ['type' => 'textarea', 'name' => 'sexual_kap', 'label' => 'Knowledge, Attitudes, Practices (enquire for sexually transmitted diseases)', 'col' => 12, 'rows' => 2],
            ['type' => 'textarea', 'name' => 'adolescent_sexual_activity', 'label' => 'Adolescent Sexual Activity', 'col' => 12, 'rows' => 2],
            ['type' => 'textarea', 'name' => 'occupational_history', 'label' => 'Occupational History', 'col' => 12, 'rows' => 3],
            ['type' => 'repeater', 'name' => 'occupation_table', 'label' => 'Work record', 'col' => 12, 'min' => 2,
                'columns' => [
                    'organization' => ['label' => 'Name of the Organization', 'type' => 'text'],
                    'posting'      => ['label' => 'Posting', 'type' => 'text'],
                    'duration'     => ['label' => 'Duration', 'type' => 'text'],
                    'remarks'      => ['label' => 'Remarks', 'type' => 'text'],
                ]],
            ['type' => 'textarea', 'name' => 'occupation_details', 'label' => 'Specify if any details', 'col' => 12, 'rows' => 2],
            ['type' => 'textarea', 'name' => 'marital_history', 'label' => 'Marital History', 'col' => 12, 'rows' => 3],
            ['type' => 'textarea', 'name' => 'family_tree_procreation', 'label' => 'Family Tree (family of procreation)', 'col' => 12, 'rows' => 3],
            ['type' => 'textarea', 'name' => 'interpersonal_relations', 'label' => 'Interpersonal Relations and Social Activity', 'col' => 12, 'rows' => 3],

            ['type' => 'section', 'label' => 'Premorbid personality'],
            ['type' => 'textarea', 'name' => 'pm_self', 'label' => 'Self', 'col' => 6, 'rows' => 2],
            ['type' => 'textarea', 'name' => 'pm_relations', 'label' => 'Relations', 'col' => 6, 'rows' => 2],
            ['type' => 'textarea', 'name' => 'pm_work_leisure', 'label' => 'Work and Leisure', 'col' => 6, 'rows' => 2],
            ['type' => 'textarea', 'name' => 'pm_mood', 'label' => 'Mood', 'col' => 6, 'rows' => 2],
            ['type' => 'textarea', 'name' => 'pm_character', 'label' => 'Character', 'col' => 6, 'rows' => 2],
            ['type' => 'textarea', 'name' => 'pm_attitudes', 'label' => 'Attitudes and Standards', 'col' => 6, 'rows' => 2],
            ['type' => 'textarea', 'name' => 'pm_habits', 'label' => 'Habits', 'col' => 12, 'rows' => 2],

            ['type' => 'section', 'label' => 'Mental status examination'],
            ['type' => 'radio', 'name' => 'mse_general_appearance', 'label' => 'General Appearance', 'col' => 6, 'options' => ['Kempt', 'Well Kempt', 'Not Kempt']],
            ['type' => 'radio', 'name' => 'mse_behaviour', 'label' => 'Behaviour', 'col' => 6, 'options' => ['Kempt', 'Well Kempt', 'Not Kempt', 'Aggressive']],
            ['type' => 'radio', 'name' => 'mse_appearance', 'label' => 'Appearance', 'col' => 6, 'options' => ['Tidy', 'Untidy']],
            ['type' => 'radio', 'name' => 'mse_eye_contact', 'label' => 'Eye Contact', 'col' => 6, 'options' => ['Maintained', 'Not Maintained']],
            ['type' => 'checkbox', 'name' => 'mse_manner', 'label' => 'Manner of Relation', 'col' => 12, 'options' => ['Over Familiar', 'Disinhibited', 'Relaxed', 'Tense', 'Aggressive', 'Dysphoric', 'Euthymic']],
            ['type' => 'radio', 'name' => 'mse_psychomotor', 'label' => 'Psychomotor Activity', 'col' => 6, 'options' => ['Normal', 'Increased', 'Decreased']],
            ['type' => 'checkbox', 'name' => 'mse_mood', 'label' => 'Mood', 'col' => 6, 'options' => ['Euphoric', 'Elevated', 'Depressed', 'Anxious', 'Dysthymic']],
            ['type' => 'checkbox', 'name' => 'mse_speech', 'label' => 'Speech', 'col' => 6, 'options' => ['Relevant', 'Coherent', 'Irrelevant', 'Incoherent', 'Circumstantial']],
            ['type' => 'checkbox', 'name' => 'mse_affect', 'label' => 'Affect', 'col' => 6, 'options' => ['Cheerful', 'Reactive', 'Sad', 'Anxious', 'Restricted']],
            ['type' => 'radio', 'name' => 'mse_insight', 'label' => 'Insight', 'col' => 6, 'options' => ['Partial', 'Present', 'Absent', 'Poor']],
            ['type' => 'radio', 'name' => 'mse_memory', 'label' => 'Memory', 'col' => 6, 'options' => ['Intact', 'Poor', 'Impaired']],
            ['type' => 'checkbox', 'name' => 'mse_thought', 'label' => 'Thought', 'col' => 12, 'options' => ['Delusion of Persecution', 'Delusion of Reference', 'Delusion of Grandiosity', 'Suspiciousness', 'Suicidal Ideas', 'Delusion of Control', 'No Psychopathology']],
            ['type' => 'checkbox', 'name' => 'mse_perception', 'label' => 'Perception', 'col' => 12, 'options' => ['No Observation', 'Hallucination', 'Visual Hallucination', 'Olfactory Hallucination', 'Gustatory Hallucination', 'Tactile Hallucination']],
            ['type' => 'radio', 'name' => 'mse_orientation', 'label' => 'Orientation', 'col' => 6, 'options' => ['Oriented', 'Partially Oriented', 'Disoriented']],
            ['type' => 'radio', 'name' => 'mse_conscious', 'label' => 'Conscious', 'col' => 6, 'options' => ['Conscious', 'Unconscious', 'Blackout']],

            ['type' => 'section', 'label' => 'Diagnosis, management & prognosis'],
            ['type' => 'grid', 'name' => 'diagnostic_formulation', 'label' => 'Diagnostic Formulation', 'col' => 12,
                'rows' => ['1', '2', '3', '4', '5'],
                'columns' => ['text' => ['label' => 'Formulation', 'type' => 'text']]],
            ['type' => 'textarea', 'name' => 'final_provisional_diagnosis', 'label' => 'Provisional Diagnosis', 'col' => 12, 'rows' => 2],
            ['type' => 'textarea', 'name' => 'mgmt_physical', 'label' => 'Management Plan – Physical Investigations', 'col' => 6, 'rows' => 3],
            ['type' => 'textarea', 'name' => 'mgmt_psychological', 'label' => 'Management Plan – Psychological Assessments', 'col' => 6, 'rows' => 3],
            ['type' => 'textarea', 'name' => 'treatment_physical', 'label' => 'Treatment – Physical', 'col' => 6, 'rows' => 3],
            ['type' => 'textarea', 'name' => 'treatment_psychological', 'label' => 'Treatment – Psychological', 'col' => 6, 'rows' => 3],
            ['type' => 'textarea', 'name' => 'prognosis', 'label' => 'Prognosis', 'col' => 12, 'rows' => 2],
        ],
    ],

    /* =====================================================================
     | COUNSELLOR NOTE  (Patient's report + Counsellor's note)
     * ===================================================================== */
    'counsellor-note' => [
        'title'       => 'Counsellor Note',
        'menu'        => 'Counsellor Note',
        'icon'        => 'fa-solid fa-comments',
        'staff_label' => 'Counsellor',
        'fields'      => [
            ['type' => 'section', 'label' => 'Patient\'s report'],
            ['type' => 'text', 'name' => 'patient_name', 'label' => 'Name of the Patient', 'col' => 6, 'prefill' => 'name'],
            ['type' => 'text', 'name' => 'ip_number', 'label' => 'IP Number', 'col' => 3, 'prefill' => 'ip_number'],
            ['type' => 'date', 'name' => 'report_date', 'label' => 'Report Date', 'col' => 3],
            ['type' => 'radio', 'name' => 'reliability', 'label' => 'Reliability', 'col' => 6, 'options' => ['Satisfactory', 'Unsatisfactory']],
            ['type' => 'radio', 'name' => 'adequacy', 'label' => 'Adequacy', 'col' => 6, 'options' => ['Adequate', 'Inadequate']],
            ['type' => 'repeater', 'name' => 'presenting_complaints', 'label' => 'Presenting Complaints', 'col' => 12, 'min' => 3,
                'columns' => [
                    'complaint' => ['label' => 'Presenting Complaints', 'type' => 'text'],
                    'duration'  => ['label' => 'Duration', 'type' => 'text'],
                ]],
            ['type' => 'textarea', 'name' => 'history', 'label' => 'History of Presenting Illness', 'col' => 12, 'rows' => 5,
                'hint' => 'Nature of onset (abrupt / subacute / insidious / not known), precipitating events, evolution and course of each symptom, modifying factors, impact on functional ability, relevant negative history, treatment received, response and side effects.'],
            ['type' => 'textarea', 'name' => 'details', 'label' => 'Specify in Details', 'col' => 12, 'rows' => 4],

            ['type' => 'section', 'label' => 'Counsellor\'s note'],
            ['type' => 'textarea', 'name' => 'counsellor_note', 'label' => 'Counsellor\'s Note', 'col' => 12, 'rows' => 10],
        ],
    ],
];
