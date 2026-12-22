<?php

return [
    'allow_registration' => env('EHS_ALLOW_REGISTRATION', false),
    'expiry_soon_days' => 60,
    'drill_interval_days' => 180,

    'roles' => [
        'admin' => 'Administrator',
        'manager' => 'EHS Manager',
        'supervisor' => 'Supervisor',
        'worker' => 'Worker',
        'auditor' => 'Auditor (read-only)',
    ],
    // modules only administrators may touch
    'admin_modules' => ['users', 'settings', 'audit', 'sites'],
    // integrity-sensitive data: administrators/managers edit; supervisors and auditors view; workers have no access
    'manager_modules' => ['workhours'],
    // modules a worker may create records in
    'worker_create' => ['incidents', 'observations', 'inspections', 'permits', 'ai', 'comments'],

    'severities' => ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical'],

    'incident_types' => [
        'near_miss' => 'Near-Miss', 'first_aid' => 'First-Aid Injury', 'medical_treatment' => 'Medical Treatment Injury',
        'lost_time' => 'Lost Time Injury', 'property_damage' => 'Property Damage', 'environmental' => 'Environmental Release',
        'unsafe_act' => 'Unsafe Act', 'unsafe_condition' => 'Unsafe Condition',
    ],
    'recordable_types' => ['medical_treatment', 'lost_time'],
    'incident_statuses' => ['reported' => 'Reported', 'investigating' => 'Investigating', 'actions' => 'Actions Pending', 'closed' => 'Closed'],
    'root_causes' => [
        'Human Factors / Behaviour', 'Equipment / Machinery', 'Process / Procedure', 'Training / Competence',
        'Environment / Housekeeping', 'Management / Supervision', 'Design / Engineering',
    ],

    'capa_statuses' => ['open' => 'Open', 'in_progress' => 'In Progress', 'pending_verification' => 'Pending Verification', 'closed' => 'Closed'],
    'hazard_categories' => [
        'PPE Violation', 'Slip/Trip/Fall', 'Electrical', 'Fire Hazard', 'Chemical/Spill', 'Machine Guarding', 'Ergonomic',
        'Blocked Exit', 'Work at Height', 'Housekeeping', 'Other',
    ],
    'ppe' => ['Hard Hat', 'Safety Goggles', 'Ear Protection', 'High-Vis Vest', 'Safety Boots', 'Respirator', 'Safety Gloves', 'Safety Harness', 'Face Shield'],
    'hazard_classes' => ['Flammable', 'Oxidizer', 'Acid', 'Base', 'Corrosive', 'Toxic', 'Compressed Gas', 'Explosive', 'Environmental', 'Health Hazard', 'Irritant'],
    'control_levels' => ['Elimination', 'Substitution', 'Engineering', 'Administrative', 'PPE'],
    'inspection_types' => ['PPE Check', 'Housekeeping/5S', 'Fire & Electrical', 'Machinery Guarding', 'Height/Scaffolding'],

    'permit_types' => [
        'hot_work' => 'Hot Work', 'confined_space' => 'Confined Space Entry', 'loto' => 'Lockout / Tagout', 'work_at_height' => 'Work at Height',
        'electrical' => 'Electrical Isolation', 'excavation' => 'Excavation', 'cold_work' => 'General Cold Work',
    ],
    'permit_checklists' => [
        'hot_work' => ['Combustibles removed or shielded within 11 m', 'Charged extinguisher within reach', 'Fire watch assigned (during work and 30 min after)', 'Gas test done where flammable vapours may exist', 'Sprinklers / detection operational', 'Workers wearing correct welding PPE'],
        'confined_space' => ['Energy and process lines isolated / locked out', 'Atmosphere tested (O₂ 19.5–23.5 %, LEL < 10 %)', 'Attendant stationed outside', 'Rescue plan and equipment ready', 'Entrants wearing harness with retrieval line', 'Communication established'],
        'loto' => ['Affected employees notified', 'All energy sources identified', 'Energy isolated and personal lock applied', 'Stored energy released or restrained', 'Isolation verified by try-start'],
        'work_at_height' => ['Edge protection / guardrails in place', 'Scaffold inspected and tagged', 'Harness anchored to rated point', 'Exclusion zone set below', 'Rescue plan available'],
        'electrical' => ['Circuit identified and de-energised', 'Lock and tag applied', 'Absence of voltage verified', 'Insulated tools and PPE available'],
        'excavation' => ['Underground services located', 'Shoring / sloping adequate', 'Barriers and signage placed', 'Safe access and egress provided'],
        'cold_work' => ['Area barricaded and signed', 'Workers briefed on hazards', 'Housekeeping adequate'],
    ],
    'permit_statuses' => ['draft' => 'Draft', 'pending' => 'Pending Approval', 'approved' => 'Approved', 'active' => 'Active', 'closed' => 'Closed', 'rejected' => 'Rejected'],
    'check_frequencies' => ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'quarterly' => 'Quarterly'],
    'drill_types' => ['Fire Evacuation', 'Chemical Spill', 'Medical Emergency', 'Gas Leak', 'Earthquake / Structural'],
    'compliance_categories' => ['Licence', 'Certificate', 'Statutory Inspection', 'Insurance', 'Consent / NOC'],
    'equipment_types' => ['Fire Extinguisher', 'First-Aid Kit', 'Gas Detector', 'Safety Harness', 'Eye Wash Station', 'PPE Stock', 'Emergency Lighting', 'Lifting Tackle', 'Pressure Vessel'],

    'ai' => [
        'gemini_model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'openai_model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
    ],
];
