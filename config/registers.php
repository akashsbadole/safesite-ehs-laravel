<?php

use App\Models\Chemical;
use App\Models\ComplianceItem;
use App\Models\Contractor;
use App\Models\Course;
use App\Models\Drill;
use App\Models\EmergencyContact;
use App\Models\Equipment;
use App\Models\Observation;
use App\Models\Site;
use App\Models\WorkHour;
use App\Models\Zone;
use App\Support\RegisterHooks;

/*
 | Config-driven registers. Each entry produces list / create / edit / show / delete / CSV export
 | screens through RegistryController, with attachments and an audit trail where the model supports them.
 | Field types: text textarea number date datetime select zone user multi lines bool
 | Option tokens: 'config:ehs.key' or 'users'. Rule placeholder {id} is replaced on update.
 */
return [
    'chemicals' => [
        'model' => Chemical::class, 'module' => 'chemicals', 'title' => 'Chemical & SDS Register', 'singular' => 'Chemical', 'icon' => '🧪',
        'with' => ['zone'], 'search' => ['name', 'cas_no', 'supplier'], 'order' => ['name', 'asc'],
        'extras' => [RegisterHooks::class, 'chemicalExtras'], 'extras_view' => 'registers.extras.chemicals',
        'columns' => [
            ['key' => 'name', 'label' => 'Chemical', 'link' => true],
            ['key' => 'hazard_classes', 'label' => 'Hazards', 'type' => 'chips'],
            ['key' => 'zone.name', 'label' => 'Storage zone'],
            ['key' => 'quantity', 'label' => 'Quantity'],
            ['key' => 'sds_review_due', 'label' => 'SDS review due', 'type' => 'expiry', 'soon' => 30],
        ],
        'fields' => [
            ['name' => 'name', 'label' => 'Chemical name', 'type' => 'text', 'rules' => 'required|string|max:150', 'class' => 'md:col-span-2'],
            ['name' => 'cas_no', 'label' => 'CAS number', 'type' => 'text', 'rules' => 'nullable|string|max:40'],
            ['name' => 'zone_id', 'label' => 'Storage zone', 'type' => 'zone', 'rules' => 'nullable|integer|exists:zones,id'],
            ['name' => 'hazard_classes', 'label' => 'GHS hazard classes', 'type' => 'multi', 'options' => 'config:ehs.hazard_classes', 'rules' => 'nullable|array', 'class' => 'md:col-span-2'],
            ['name' => 'quantity', 'label' => 'Quantity on site', 'type' => 'text', 'rules' => 'nullable|string|max:60'],
            ['name' => 'container', 'label' => 'Container', 'type' => 'text', 'rules' => 'nullable|string|max:80'],
            ['name' => 'supplier', 'label' => 'Supplier', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
            ['name' => 'sds_revised_on', 'label' => 'SDS revision date', 'type' => 'date', 'rules' => 'nullable|date'],
            ['name' => 'sds_review_due', 'label' => 'SDS review due', 'type' => 'date', 'rules' => 'nullable|date'],
            ['name' => 'ppe', 'label' => 'Required PPE', 'type' => 'multi', 'options' => 'config:ehs.ppe', 'rules' => 'nullable|array', 'class' => 'md:col-span-2'],
            ['name' => 'storage_notes', 'label' => 'Storage notes', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000', 'class' => 'md:col-span-2', 'hide_list' => true],
            ['name' => 'first_aid', 'label' => 'First aid', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000', 'hide_list' => true],
            ['name' => 'spill_response', 'label' => 'Spill response', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000', 'hide_list' => true],
        ],
        'ai' => 'chemical',
    ],
    'equipment' => [
        'model' => Equipment::class, 'module' => 'equipment', 'title' => 'Safety Equipment & PPE', 'singular' => 'Equipment', 'icon' => '🧯',
        'with' => ['zone'], 'search' => ['name', 'serial_no', 'type'], 'order' => ['next_due_on', 'asc'],
        'before_save' => [RegisterHooks::class, 'equipment'],
        'filters' => [['name' => 'type', 'label' => 'Type', 'options' => 'config:ehs.equipment_types']],
        'actions' => ['inspect' => ['label' => 'Mark inspected today', 'handler' => [RegisterHooks::class, 'equipmentInspect'], 'verb' => 'update']],
        'columns' => [
            ['key' => 'name', 'label' => 'Equipment', 'link' => true],
            ['key' => 'type', 'label' => 'Type'],
            ['key' => 'zone.name', 'label' => 'Zone'],
            ['key' => 'next_due_on', 'label' => 'Next due', 'type' => 'expiry', 'soon' => 30],
            ['key' => 'quantity', 'label' => 'Stock', 'type' => 'stock'],
        ],
        'fields' => [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:150', 'class' => 'md:col-span-2'],
            ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'options' => 'config:ehs.equipment_types', 'rules' => 'required|string|max:60'],
            ['name' => 'zone_id', 'label' => 'Zone', 'type' => 'zone', 'rules' => 'nullable|integer|exists:zones,id'],
            ['name' => 'serial_no', 'label' => 'Serial / tag', 'type' => 'text', 'rules' => 'nullable|string|max:80'],
            ['name' => 'assigned_to', 'label' => 'Responsible person', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
            ['name' => 'last_inspected_on', 'label' => 'Last inspected / calibrated', 'type' => 'date', 'rules' => 'required|date|before_or_equal:today', 'hide_list' => true],
            ['name' => 'interval_days', 'label' => 'Interval (days)', 'type' => 'number', 'rules' => 'required|integer|min:1|max:3650', 'hide_list' => true],
            ['name' => 'quantity', 'label' => 'Quantity (stock items)', 'type' => 'number', 'rules' => 'nullable|integer|min:0', 'hide_list' => true],
            ['name' => 'min_quantity', 'label' => 'Minimum stock', 'type' => 'number', 'rules' => 'nullable|integer|min:0', 'hide_list' => true],
            ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000', 'class' => 'md:col-span-2', 'hide_list' => true],
        ],
    ],
    'compliance' => [
        'model' => ComplianceItem::class, 'module' => 'compliance', 'title' => 'Statutory Compliance Register', 'singular' => 'Compliance item', 'icon' => '📜',
        'search' => ['title', 'authority', 'ref_no', 'owner'], 'order' => ['expires_on', 'asc'],
        'filters' => [['name' => 'category', 'label' => 'Category', 'options' => 'config:ehs.compliance_categories']],
        'columns' => [
            ['key' => 'title', 'label' => 'Licence / requirement', 'link' => true],
            ['key' => 'category', 'label' => 'Category'],
            ['key' => 'authority', 'label' => 'Authority'],
            ['key' => 'owner', 'label' => 'Owner'],
            ['key' => 'expires_on', 'label' => 'Expires', 'type' => 'expiry'],
        ],
        'fields' => [
            ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:200', 'class' => 'md:col-span-2'],
            ['name' => 'category', 'label' => 'Category', 'type' => 'select', 'options' => 'config:ehs.compliance_categories', 'rules' => 'required|string|max:60'],
            ['name' => 'authority', 'label' => 'Issuing authority', 'type' => 'text', 'rules' => 'nullable|string|max:150'],
            ['name' => 'ref_no', 'label' => 'Reference no.', 'type' => 'text', 'rules' => 'nullable|string|max:80'],
            ['name' => 'owner', 'label' => 'Responsible owner', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
            ['name' => 'issued_on', 'label' => 'Issued on', 'type' => 'date', 'rules' => 'nullable|date', 'hide_list' => true],
            ['name' => 'expires_on', 'label' => 'Expires on', 'type' => 'date', 'rules' => 'required|date'],
            ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000', 'class' => 'md:col-span-2', 'hide_list' => true],
        ],
    ],
    'contractors' => [
        'model' => Contractor::class, 'module' => 'contractors', 'title' => 'Contractor Management', 'singular' => 'Contractor', 'icon' => '👷',
        'search' => ['company', 'trade', 'contact_name'], 'order' => ['company', 'asc'],
        'filters' => [['name' => 'status', 'label' => 'Status', 'options' => ['approved' => 'Approved', 'pending' => 'Pending', 'suspended' => 'Suspended']]],
        'columns' => [
            ['key' => 'company', 'label' => 'Company', 'link' => true],
            ['key' => 'trade', 'label' => 'Trade'],
            ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
            ['key' => 'insurance_expiry', 'label' => 'Insurance expiry', 'type' => 'expiry'],
            ['key' => 'safety_rating', 'label' => 'Safety rating', 'type' => 'stars'],
        ],
        'fields' => [
            ['name' => 'company', 'label' => 'Company', 'type' => 'text', 'rules' => 'required|string|max:150', 'class' => 'md:col-span-2'],
            ['name' => 'trade', 'label' => 'Trade / scope', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
            ['name' => 'status', 'label' => 'Approval status', 'type' => 'select', 'options' => ['approved' => 'Approved', 'pending' => 'Pending', 'suspended' => 'Suspended'], 'rules' => 'required|in:approved,pending,suspended'],
            ['name' => 'contact_name', 'label' => 'Contact person', 'type' => 'text', 'rules' => 'nullable|string|max:120', 'hide_list' => true],
            ['name' => 'phone', 'label' => 'Phone', 'type' => 'text', 'rules' => 'nullable|string|max:40', 'hide_list' => true],
            ['name' => 'email', 'label' => 'Email', 'type' => 'text', 'rules' => 'nullable|email|max:150', 'hide_list' => true],
            ['name' => 'insurance_expiry', 'label' => 'Insurance expiry', 'type' => 'date', 'rules' => 'nullable|date'],
            ['name' => 'induction_date', 'label' => 'Site induction date', 'type' => 'date', 'rules' => 'nullable|date', 'hide_list' => true],
            ['name' => 'safety_rating', 'label' => 'Safety rating (1-5)', 'type' => 'number', 'rules' => 'nullable|integer|min:1|max:5'],
            ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000', 'class' => 'md:col-span-2', 'hide_list' => true],
        ],
    ],
    'observations' => [
        'model' => Observation::class, 'module' => 'observations', 'title' => 'Safety Observations (BBS)', 'singular' => 'Observation', 'icon' => '👁️',
        'with' => ['zone', 'reporter'], 'search' => ['description', 'category'], 'order' => ['observed_at', 'desc'],
        'defaults' => ['reported_by' => '@user'],
        'filters' => [['name' => 'type', 'label' => 'Type', 'options' => ['safe' => 'Safe behaviour', 'unsafe' => 'Unsafe act / condition', 'positive' => 'Positive recognition']], ['name' => 'status', 'label' => 'Status', 'options' => ['open' => 'Open', 'resolved' => 'Resolved']]],
        'columns' => [
            ['key' => 'observed_at', 'label' => 'When', 'type' => 'datetime'],
            ['key' => 'type', 'label' => 'Type', 'type' => 'badge'],
            ['key' => 'description', 'label' => 'Observation', 'link' => true, 'limit' => 70],
            ['key' => 'zone.name', 'label' => 'Zone'],
            ['key' => 'severity', 'label' => 'Severity', 'type' => 'badge'],
            ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
        ],
        'fields' => [
            ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'options' => ['safe' => 'Safe behaviour', 'unsafe' => 'Unsafe act / condition', 'positive' => 'Positive recognition'], 'rules' => 'required|in:safe,unsafe,positive'],
            ['name' => 'category', 'label' => 'Category', 'type' => 'select', 'options' => 'config:ehs.hazard_categories', 'rules' => 'nullable|string|max:80', 'hide_list' => true],
            ['name' => 'zone_id', 'label' => 'Zone', 'type' => 'zone', 'rules' => 'nullable|integer|exists:zones,id'],
            ['name' => 'observed_at', 'label' => 'Observed at', 'type' => 'datetime', 'rules' => 'required|date', 'default' => '@now'],
            ['name' => 'severity', 'label' => 'Severity', 'type' => 'select', 'options' => 'config:ehs.severities', 'rules' => 'required|in:low,medium,high,critical'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['open' => 'Open', 'resolved' => 'Resolved'], 'rules' => 'required|in:open,resolved'],
            ['name' => 'description', 'label' => 'What did you observe?', 'type' => 'textarea', 'rules' => 'required|string|max:3000', 'class' => 'md:col-span-2', 'hide_list' => true],
            ['name' => 'action_taken', 'label' => 'Immediate action taken', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000', 'class' => 'md:col-span-2', 'hide_list' => true],
        ],
    ],
    'drills' => [
        'model' => Drill::class, 'module' => 'emergency', 'title' => 'Emergency Drills', 'singular' => 'Drill', 'icon' => '🚒',
        'with' => ['zone'], 'order' => ['held_at', 'desc'], 'search' => ['type', 'conducted_by'],
        'extras' => [RegisterHooks::class, 'drillExtras'], 'extras_view' => 'registers.extras.drills',
        'columns' => [
            ['key' => 'held_at', 'label' => 'Date', 'type' => 'datetime', 'link' => true],
            ['key' => 'type', 'label' => 'Drill type'],
            ['key' => 'zone.name', 'label' => 'Zone'],
            ['key' => 'participants', 'label' => 'Participants'],
            ['key' => 'evacuation_time_sec', 'label' => 'Time (s)', 'type' => 'drilltime'],
        ],
        'fields' => [
            ['name' => 'type', 'label' => 'Drill type', 'type' => 'select', 'options' => 'config:ehs.drill_types', 'rules' => 'required|string|max:60'],
            ['name' => 'held_at', 'label' => 'Held at', 'type' => 'datetime', 'rules' => 'required|date', 'default' => '@now'],
            ['name' => 'zone_id', 'label' => 'Zone', 'type' => 'zone', 'rules' => 'nullable|integer|exists:zones,id'],
            ['name' => 'participants', 'label' => 'Participants', 'type' => 'number', 'rules' => 'required|integer|min:0'],
            ['name' => 'evacuation_time_sec', 'label' => 'Evacuation time (sec)', 'type' => 'number', 'rules' => 'nullable|integer|min:0', 'hide_list' => true],
            ['name' => 'target_time_sec', 'label' => 'Target time (sec)', 'type' => 'number', 'rules' => 'nullable|integer|min:0', 'hide_list' => true],
            ['name' => 'conducted_by', 'label' => 'Conducted by', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
            ['name' => 'observations', 'label' => 'Observations', 'type' => 'textarea', 'rules' => 'nullable|string|max:3000', 'class' => 'md:col-span-2', 'hide_list' => true],
            ['name' => 'findings', 'label' => 'Findings (one per line)', 'type' => 'lines', 'rules' => 'nullable|string|max:3000', 'class' => 'md:col-span-2', 'hide_list' => true],
        ],
    ],
    'contacts' => [
        'model' => EmergencyContact::class, 'module' => 'emergency', 'title' => 'Emergency Contacts & Muster Points', 'singular' => 'Contact', 'icon' => '☎️',
        'search' => ['name', 'role', 'phone'], 'order' => ['kind', 'asc'],
        'columns' => [['key' => 'name', 'label' => 'Name', 'link' => true], ['key' => 'kind', 'label' => 'Kind', 'type' => 'badge'], ['key' => 'role', 'label' => 'Role'], ['key' => 'phone', 'label' => 'Phone'], ['key' => 'notes', 'label' => 'Notes', 'limit' => 60]],
        'fields' => [
            ['name' => 'kind', 'label' => 'Kind', 'type' => 'select', 'options' => ['contact' => 'Emergency contact', 'muster' => 'Muster point'], 'rules' => 'required|in:contact,muster'],
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:150'],
            ['name' => 'role', 'label' => 'Role / group', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
            ['name' => 'phone', 'label' => 'Phone / extension', 'type' => 'text', 'rules' => 'nullable|string|max:60'],
            ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000', 'class' => 'md:col-span-2'],
        ],
    ],
    'courses' => [
        'model' => Course::class, 'module' => 'training', 'title' => 'Training Courses', 'singular' => 'Course', 'icon' => '🎓',
        'search' => ['name'], 'order' => ['name', 'asc'],
        'columns' => [['key' => 'name', 'label' => 'Course', 'link' => true], ['key' => 'valid_months', 'label' => 'Valid (months)'], ['key' => 'description', 'label' => 'Description', 'limit' => 80]],
        'fields' => [
            ['name' => 'name', 'label' => 'Course name', 'type' => 'text', 'rules' => 'required|string|max:150|unique:courses,name,{id}'],
            ['name' => 'valid_months', 'label' => 'Certificate validity (months)', 'type' => 'number', 'rules' => 'required|integer|min:1|max:120'],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000', 'class' => 'md:col-span-2'],
        ],
    ],
    'zones' => [
        'model' => Zone::class, 'module' => 'sites', 'title' => 'Plant Zones', 'singular' => 'Zone', 'icon' => '🗺️',
        'search' => ['name'], 'order' => ['name', 'asc'],
        'columns' => [['key' => 'name', 'label' => 'Zone', 'link' => true]],
        'fields' => [['name' => 'name', 'label' => 'Zone name', 'type' => 'text', 'rules' => 'required|string|max:120']],
    ],
    'sites' => [
        'model' => Site::class, 'module' => 'sites', 'title' => 'Sites', 'singular' => 'Site', 'icon' => '🏭',
        'search' => ['name', 'code'], 'order' => ['name', 'asc'],
        'columns' => [['key' => 'name', 'label' => 'Site', 'link' => true], ['key' => 'code', 'label' => 'Code'], ['key' => 'address', 'label' => 'Address'], ['key' => 'is_active', 'label' => 'Active', 'type' => 'bool']],
        'fields' => [
            ['name' => 'name', 'label' => 'Site name', 'type' => 'text', 'rules' => 'required|string|max:150'],
            ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'rules' => 'required|string|max:30|unique:sites,code,{id}'],
            ['name' => 'address', 'label' => 'Address', 'type' => 'text', 'rules' => 'nullable|string|max:250', 'class' => 'md:col-span-2'],
            ['name' => 'is_active', 'label' => 'Active', 'type' => 'bool', 'rules' => 'boolean'],
        ],
    ],
    'work-hours' => [
        'model' => WorkHour::class, 'module' => 'workhours', 'title' => 'Hours Worked (for TRIR / LTIFR)', 'singular' => 'Monthly hours', 'icon' => '⏱️',
        'search' => [], 'order' => ['month', 'desc'], 'before_save' => [RegisterHooks::class, 'workHours'],
        'columns' => [['key' => 'month', 'label' => 'Month', 'type' => 'month', 'link' => true], ['key' => 'hours', 'label' => 'Hours worked', 'type' => 'number']],
        'fields' => [
            ['name' => 'month', 'label' => 'Month (any date in the month)', 'type' => 'date', 'rules' => 'required|date'],
            ['name' => 'hours', 'label' => 'Total hours worked by all employees + contractors', 'type' => 'number', 'rules' => 'required|numeric|min:0|max:100000000'],
        ],
    ],
];
