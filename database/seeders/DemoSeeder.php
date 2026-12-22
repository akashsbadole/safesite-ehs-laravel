<?php

namespace Database\Seeders;

use App\Models\AiInspection;
use App\Models\Capa;
use App\Models\ChecklistItem;
use App\Models\ChecklistTemplate;
use App\Models\Chemical;
use App\Models\ComplianceItem;
use App\Models\Contractor;
use App\Models\Course;
use App\Models\Drill;
use App\Models\EmergencyContact;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\InspectionResponse;
use App\Models\InspectionSchedule;
use App\Models\Observation;
use App\Models\Permit;
use App\Models\RiskAssessment;
use App\Models\RiskStep;
use App\Models\Setting;
use App\Models\Site;
use App\Models\ToolboxTalk;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Models\WorkHour;
use App\Models\Zone;
use App\Services\Ai\Fallbacks;
use App\Support\Ref;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Demo workspace. All demo users share the password "Password123!" — change or remove in production. */
class DemoSeeder extends Seeder
{
    private Site $s1;

    private Site $s2;

    private array $z = [];

    private array $u = [];

    private function d(int $daysAgo, int $h = 9): \Carbon\Carbon
    {
        return now()->subDays($daysAgo)->setTime($h, 15);
    }

    public function run(): void
    {
        Setting::put('org_name', 'Apex Industrial Works');
        $this->s1 = Site::create(['name' => 'Plant 1 — Main Works', 'code' => 'PLANT-01', 'address' => 'Industrial Estate, Phase II']);
        $this->s2 = Site::create(['name' => 'Plant 2 — Warehouse & Logistics', 'code' => 'PLANT-02', 'address' => 'Logistics Park, Gate 4']);
        foreach (['Assembly Line A', 'Assembly Line B', 'Chemical Storage', 'Welding Bay', 'Loading Dock', 'Electrical Room', 'Warehouse Aisle 4', 'CNC Machine Shop', 'Construction Block C'] as $n) {
            $this->z[$n] = Zone::create(['site_id' => $this->s1->id, 'name' => $n])->id;
        }
        foreach (['Cold Storage', 'Dispatch Yard', 'Racking Hall'] as $n) {
            $this->z[$n] = Zone::create(['site_id' => $this->s2->id, 'name' => $n])->id;
        }
        $this->users();
        $this->training();
        $this->incidentsAndCapas();
        $this->observations();
        $this->checklists();
        $this->permits();
        $this->risk();
        $this->registers();
        $this->aiPhotos();
        $this->workHours();
    }

    private function users(): void
    {
        $rows = [
            ['admin', 'Aarav Mehta', 'admin@safesite.test', 'admin', null, 'EHS Administrator'],
            ['mgr', 'Priya Nair', 'manager@safesite.test', 'manager', null, 'EHS Manager'],
            ['sup', 'Rahul Deshmukh', 'supervisor@safesite.test', 'supervisor', $this->s1->id, 'Production Supervisor'],
            ['wrk', 'Neha Joshi', 'worker@safesite.test', 'worker', $this->s1->id, 'Warehouse Operator'],
            ['aud', 'Imran Sheikh', 'auditor@safesite.test', 'auditor', null, 'External Auditor'],
            ['suresh', 'Suresh Patil', 'suresh@safesite.test', 'supervisor', $this->s1->id, 'Electrical & Civil Lead'],
            ['vikram', 'Vikram Rao', 'vikram@safesite.test', 'supervisor', $this->s1->id, 'CNC Shop Lead'],
            ['anita', 'Anita Kulkarni', 'anita@safesite.test', 'supervisor', $this->s1->id, 'Line Supervisor'],
            ['santosh', 'Santosh Kale', 'santosh@safesite.test', 'worker', $this->s1->id, 'Welder'],
            ['arun', 'Arun More', 'arun@safesite.test', 'worker', $this->s1->id, 'Chemical Operator'],
            ['kiran', 'Kiran Singh', 'kiran@safesite.test', 'worker', $this->s2->id, 'Logistics Associate'],
        ];
        foreach ($rows as $i => [$k, $name, $email, $role, $site, $title]) {
            $this->u[$k] = User::create(['name' => $name, 'email' => $email, 'password' => 'Password123!', 'role' => $role, 'site_id' => $site, 'job_title' => $title, 'employee_no' => 'E-'.(1001 + $i), 'is_active' => true]);
        }
    }

    private function training(): void
    {
        foreach ([['Forklift Operator Licence', 24], ['First Aid & CPR', 24], ['Working at Height', 12], ['Confined Space Entry', 12], ['Fire Warden / Firefighting', 12], ['LOTO Authorised Person', 12], ['Hazmat / Chemical Handling', 12], ['Hot Work Safety', 12], ['Electrical Safety', 24]] as [$n, $m]) {
            $c[$n] = Course::create(['name' => $n, 'valid_months' => $m]);
        }
        // user => [required courses], records: [course => months ago completed]
        $plan = [
            'sup' => [['First Aid & CPR', 'Fire Warden / Firefighting'], ['First Aid & CPR' => 10, 'Fire Warden / Firefighting' => 4]],
            'mgr' => [['First Aid & CPR', 'Fire Warden / Firefighting', 'Confined Space Entry', 'Hazmat / Chemical Handling'], ['First Aid & CPR' => 6, 'Fire Warden / Firefighting' => 3, 'Confined Space Entry' => 5, 'Hazmat / Chemical Handling' => 8]],
            'anita' => [['First Aid & CPR', 'Fire Warden / Firefighting'], ['First Aid & CPR' => 23, 'Fire Warden / Firefighting' => 2]],
            'suresh' => [['LOTO Authorised Person', 'Working at Height', 'Electrical Safety'], ['LOTO Authorised Person' => 5, 'Working at Height' => 11, 'Electrical Safety' => 10]],
            'vikram' => [['LOTO Authorised Person', 'First Aid & CPR'], ['LOTO Authorised Person' => 14, 'First Aid & CPR' => 7]],
            'wrk' => [['Forklift Operator Licence', 'First Aid & CPR'], ['Forklift Operator Licence' => 23, 'First Aid & CPR' => 12]],
            'santosh' => [['Hot Work Safety', 'Working at Height'], ['Working at Height' => 3]],
            'arun' => [['Hazmat / Chemical Handling', 'Confined Space Entry'], ['Hazmat / Chemical Handling' => 4, 'Confined Space Entry' => 13]],
        ];
        foreach ($plan as $k => [$req, $recs]) {
            $this->u[$k]->requirements()->sync(collect($req)->map(fn ($n) => $c[$n]->id)->all());
            foreach ($recs as $course => $ago) {
                $done = now()->subMonths($ago)->toDateString();
                TrainingRecord::create(['user_id' => $this->u[$k]->id, 'course_id' => $c[$course]->id, 'completed_on' => $done, 'expires_on' => now()->subMonths($ago)->addMonths($c[$course]->valid_months)->toDateString(), 'certificate_no' => 'CERT-'.random_int(1000, 9999)]);
            }
        }
    }

    private function capa(string $title, string $cat, string $sev, string $zone, string $status, int $created, int $due, ?string $owner, string $desc, array $actions, $source = null): Capa
    {
        $c = Capa::create(['reference' => Ref::next('CAPA', 'capas', false), 'title' => $title, 'description' => $desc, 'category' => $cat, 'severity' => $sev, 'status' => $status, 'zone_id' => $this->z[$zone],
            'assigned_to' => $owner ? $this->u[$owner]->id : null, 'created_by' => $this->u['mgr']->id, 'due_date' => now()->addDays($due)->toDateString(), 'actions' => $actions, 'source_type' => $source ? $source::class : null, 'source_id' => $source?->id]);
        $c->forceFill(['created_at' => $this->d($created), 'updated_at' => $this->d($created)])->saveQuietly();
        if (in_array($status, ['pending_verification', 'closed'], true)) {
            $c->forceFill(['completed_at' => $this->d(max(0, $created - 3)), 'closure_notes' => 'Corrective action completed and checked on site.'])->saveQuietly();
        }
        if ($status === 'closed') {
            $c->forceFill(['verified_by' => $this->u['mgr']->id, 'verified_at' => $this->d(max(0, $created - 4))])->saveQuietly();
        }

        return $c;
    }

    private function incidentsAndCapas(): void
    {
        $rows = [
            ['near_miss', 'high', 'Loading Dock', 2, 'Forklift reversed within 1 m of a pedestrian', 'Forklift reversed near the dock apron while a worker crossed an unmarked area.', ['Forklift nearly struck a pedestrian', 'Pedestrian crossed an unmarked area', 'Markings worn off', 'Not in repaint schedule'], 'Process / Procedure', 'Pedestrian route markings not covered by the periodic repaint schedule.', 'investigating', 0, 0, 'wrk'],
            ['first_aid', 'low', 'Assembly Line A', 6, 'Minor finger cut while clearing a jam', 'Operator cut a finger on a sharp edge clearing a conveyor jam. First aid on site.', ['Finger cut', 'Jam cleared by hand', 'Operator unaware of tool method'], 'Training / Competence', 'Jam-clearing procedure not covered in induction.', 'closed', 0, 0, 'sup'],
            ['medical_treatment', 'medium', 'CNC Machine Shop', 20, 'Operator struck by swarf — eye treatment', 'Metal swarf entered the eye despite safety glasses with large gaps. Treated at the clinic.', ['Swarf entered eye', 'Glasses did not seal', 'Wrong eyewear for the task'], 'Equipment / Machinery', 'Standard safety glasses issued instead of sealed goggles for turning operations.', 'actions', 0, 0, 'vikram'],
            ['lost_time', 'high', 'Welding Bay', 62, 'Slip on oily floor — sprained ankle (3 lost days)', 'Welder slipped on an oil film near the gas cylinder rack and sprained an ankle.', ['Worker slipped', 'Oil on floor', 'Hydraulic leak not reported', 'No leak-reporting routine'], 'Environment / Housekeeping', 'Leaks were tolerated and not logged as defects.', 'closed', 3, 1, 'santosh'],
            ['unsafe_act', 'medium', 'Welding Bay', 3, 'Welding without screens near walkway', 'Welding carried out without screens exposing passers-by to arc flash.', ['Screens not used', 'Stored far from the bay'], 'Human Factors / Behaviour', 'Screens are not stored at point of use.', 'investigating', 0, 0, 'santosh'],
            ['unsafe_condition', 'medium', 'Warehouse Aisle 4', 9, 'Rack upright dented by forklift', 'Racking upright found dented; aisle cordoned and load removed.', ['Upright dented', 'Forklift impact', 'No column protectors'], 'Design / Engineering', 'Rack end-frames lack impact guards.', 'actions', 0, 0, 'wrk'],
            ['near_miss', 'high', 'Construction Block C', 11, 'Spanner dropped from level 3', 'A spanner fell from level 3 and landed 2 m from workers below.', ['Tool fell from height', 'Left on unguarded edge', 'No toe boards'], 'Environment / Housekeeping', 'Platform lacked edge protection and tool tethering.', 'closed', 0, 0, 'suresh'],
            ['property_damage', 'low', 'Dispatch Yard', 15, 'Pallet truck collided with gate post', 'Pallet truck clipped a gate post; minor damage, no injury.', ['Collision with post', 'Poor visibility'], 'Design / Engineering', 'Gate post not marked or protected.', 'reported', 0, 0, 'kiran'],
            ['near_miss', 'medium', 'Chemical Storage', 1, 'Acid carboy found weeping', 'A sulphuric acid carboy was weeping from the cap seal; no spill beyond the tray.', [], null, null, 'reported', 0, 0, 'arun'],
        ];
        foreach ($rows as $n => [$type, $sev, $zone, $ago, $title, $desc, $whys, $cat, $root, $status, $lost, $_, $rep]) {
            $site = in_array($zone, ['Dispatch Yard']) ? $this->s2->id : $this->s1->id;
            $i = Incident::create(['site_id' => $site, 'zone_id' => $this->z[$zone], 'reference' => Ref::next('INC', 'incidents'), 'type' => $type, 'severity' => $sev, 'status' => $status, 'occurred_at' => $this->d($ago, 10),
                'reported_by' => $this->u[$rep]->id, 'title' => $title, 'description' => $desc, 'immediate_action' => 'Area made safe; supervisor informed.', 'lost_days' => $lost,
                'is_recordable' => in_array($type, config('ehs.recordable_types'), true), 'injured_person' => in_array($type, ['first_aid', 'medical_treatment', 'lost_time']) ? $this->u[$rep]->name : null,
                'whys' => $whys, 'root_cause' => $root, 'root_cause_category' => $cat, 'investigator_id' => $this->u['mgr']->id, 'closed_at' => $status === 'closed' ? $this->d(max(0, $ago - 5)) : null]);
            if ($n === 0) {
                $this->capa('Install pedestrian barriers and repaint dock walkways', 'Slip/Trip/Fall', 'high', 'Loading Dock', 'in_progress', 2, 2, 'wrk', 'Segregate pedestrians from forklift traffic at the dock apron.', ['Barricade walkway', 'Install convex mirrors', 'Repaint markings'], $i);
            }
            if ($n === 2) {
                $this->capa('Issue sealed goggles for all turning operations', 'PPE Violation', 'medium', 'CNC Machine Shop', 'open', 20, -3, 'vikram', 'Replace open-gap glasses with sealed goggles.', ['Procure 20 goggles', 'Brief operators'], $i);
            }
            if ($n === 5) {
                $this->capa('Fit column protectors on all rack end-frames', 'Other', 'medium', 'Warehouse Aisle 4', 'open', 9, 12, 'wrk', 'Impact guards on aisle ends.', ['Survey racks', 'Order protectors'], $i);
            }
        }
        $manual = [
            ['Exposed live wiring in MCC panel', 'Electrical', 'critical', 'Electrical Room', 'open', 1, 1, 'suresh', 'Panel door open with bare conductors near the cable entry.', ['De-energise and lock out', 'Electrician to insulate conductors', 'Fit door interlock and signage']],
            ['Missing belt-drive guard on lathe L-07', 'Machine Guarding', 'critical', 'CNC Machine Shop', 'in_progress', 4, -1, 'vikram', 'Belt and pulley drive exposed after maintenance.', ['Lock out L-07', 'Refit fixed guard', 'Add maintenance sign-off']],
            ['Scaffold level 3 missing toe boards and mid-rail', 'Work at Height', 'critical', 'Construction Block C', 'in_progress', 2, 0, 'suresh', 'Upper platform without toe board; tools stored at the edge.', ['Tag scaffold out of use', 'Install guardrails', 'Competent-person inspection']],
            ['Welder without face shield at Bay 2', 'PPE Violation', 'high', 'Welding Bay', 'in_progress', 3, 2, 'santosh', 'Contract welder without shield and with damaged gloves.', ['Issue helmet and gauntlets', 'Contractor PPE induction']],
            ['Acid carboy leaking with no containment', 'Chemical/Spill', 'high', 'Chemical Storage', 'open', 5, -2, 'arun', 'Slow leak onto bare floor; no bund or spill kit.', ['Neutralise spill', 'Transfer to bunded container', 'Stock spill kit']],
            ['Fire extinguisher blocked by pallets', 'Fire Hazard', 'high', 'Loading Dock', 'pending_verification', 8, -3, 'wrk', 'Extinguisher hidden behind pallets.', ['Clear 1 m zone', 'Floor marking and sign']],
            ['Fire exit door partially blocked by cartons', 'Blocked Exit', 'high', 'Warehouse Aisle 4', 'closed', 12, -6, 'wrk', 'Cartons stacked against the exit.', ['Clear exit', 'Hatched no-storage zone']],
            ['Oil leak near conveyor drive', 'Slip/Trip/Fall', 'medium', 'Assembly Line A', 'open', 2, 5, 'sup', 'Hydraulic oil dripping onto the walkway.', ['Contain and replace seal']],
            ['Manual lifting of 25 kg bags without aid', 'Ergonomic', 'low', 'Loading Dock', 'open', 7, 9, 'wrk', 'Bags lifted from floor to truck bed.', ['Provide pallet jack or lift table']],
        ];
        foreach ($manual as $m) {
            $this->capa(...$m);
        }
        $cap = Capa::where('reference', 'CAPA-0005')->first();   // attach proof photo to the pending verification action
    }

    private function observations(): void
    {
        $rows = [['unsafe', 'Housekeeping', 'Assembly Line B', 'Hose across the walkway creating a trip hazard', 'medium', 'resolved', 1], ['positive', 'PPE Violation', 'Welding Bay', 'Team consistently wearing full PPE and using screens — recognised at the huddle', 'low', 'resolved', 2],
            ['safe', 'Housekeeping', 'Loading Dock', 'Dock cleared and pallets stacked correctly at shift end', 'low', 'resolved', 3], ['unsafe', 'Electrical', 'Assembly Line A', 'Damaged extension cord in use at the packing table', 'high', 'open', 1],
            ['unsafe', 'PPE Violation', 'CNC Machine Shop', 'Operator running lathe without eye protection', 'high', 'open', 4], ['safe', 'Other', 'Warehouse Aisle 4', 'Forklift operator stopped for a pedestrian and used the horn at the junction', 'low', 'resolved', 5],
            ['unsafe', 'Slip/Trip/Fall', 'Loading Dock', 'Wet floor with no warning sign near the drain', 'medium', 'open', 6], ['positive', 'Other', 'Assembly Line A', 'Operator reported a damaged guard before it caused harm', 'low', 'resolved', 8]];
        foreach ($rows as [$type, $cat, $zone, $desc, $sev, $status, $ago]) {
            Observation::create(['zone_id' => $this->z[$zone], 'type' => $type, 'category' => $cat, 'description' => $desc, 'severity' => $sev, 'status' => $status, 'reported_by' => $this->u[['sup', 'wrk', 'anita'][$ago % 3]]->id, 'observed_at' => $this->d($ago, 11)]);
        }
    }

    private function checklists(): void
    {
        $defs = [
            ['Forklift Pre-Shift Check', 'pre_use', [['Operation', 'Seat belt fitted and functional', 1], ['Operation', 'Horn and reverse alarm work', 0], ['Operation', 'Service and parking brake hold', 1], ['Mechanical', 'Forks free of cracks and bends', 1], ['Mechanical', 'Mast chains and rollers lubricated', 0], ['Mechanical', 'No hydraulic leaks', 0], ['Safety', 'Fire extinguisher on board', 0], ['Safety', 'Load capacity plate legible', 0]]],
            ['Fire Extinguisher Audit', 'inspection', [['Extinguisher', 'Pressure gauge in green zone', 1], ['Extinguisher', 'Pin and tamper seal intact', 1], ['Extinguisher', 'No visible damage/corrosion', 0], ['Extinguisher', 'Accessible and unobstructed', 1], ['Extinguisher', 'Inspection tag current', 0], ['Location', 'Signage visible and mounting secure', 0]]],
            ['Hot Work Permit', 'permit', [['Preparation', 'Combustibles removed or shielded within 11 m', 1], ['Preparation', 'Fire extinguisher within reach', 1], ['Preparation', 'Fire watch assigned (during + 30 min after)', 1], ['Controls', 'Gas test done where vapours may exist', 0], ['Controls', 'Sprinklers/detection operational', 0], ['PPE', 'Correct welding PPE worn', 1]]],
            ['Confined Space Entry', 'permit', [['Isolation', 'Energy/process lines isolated and locked out', 1], ['Atmosphere', 'Atmosphere tested (O2 19.5-23.5%, LEL < 10%)', 1], ['Standby', 'Attendant stationed outside', 1], ['Rescue', 'Rescue plan and equipment ready', 1], ['PPE', 'Harness with retrieval line worn', 1], ['Comms', 'Communication established', 0]]],
            ['Lockout/Tagout (LOTO)', 'permit', [['Notification', 'Affected employees notified', 1], ['Isolation', 'All energy sources identified', 1], ['Isolation', 'Energy isolated and personal lock applied', 1], ['Verification', 'Stored energy released or restrained', 1], ['Verification', 'Isolation verified by try-start', 1]]],
            ['Weekly Fire Safety Inspection', 'inspection', [['Extinguishers', 'Pressure gauge in green zone', 1], ['Extinguishers', 'Unit accessible and unobstructed', 1], ['Extinguishers', 'Inspection tag current', 0], ['Exits', 'Exit routes clear and signed', 1], ['Exits', 'Emergency lighting works', 0], ['Alarms', 'Manual call points unobstructed', 0]]],
            ['Housekeeping / 5S Audit', 'audit', [['Walkways', 'Walkways clear and marked', 0], ['Walkways', 'No spills or leaks', 1], ['Storage', 'Materials stacked safely', 0], ['Storage', 'Chemicals labelled and bunded', 1], ['Waste', 'Waste segregated and bins not overflowing', 0]]],
            ['Machine Guarding Check', 'inspection', [['Guards', 'Fixed guards in place and secured', 1], ['Guards', 'Interlocks tested and not bypassed', 1], ['Controls', 'Emergency stops accessible and tested', 1], ['Controls', 'Lockout points identified', 0]]],
            ['Working at Height Pre-Task Check', 'pre_use', [['Access', 'Scaffold inspected and tagged', 1], ['Access', 'Guardrails and toe boards complete', 1], ['People', 'Harness inspected and anchored', 1], ['Area', 'Exclusion zone set below', 0]]],
        ];
        $tpl = [];
        foreach ($defs as [$name, $type, $items]) {
            $t = ChecklistTemplate::create(['name' => $name, 'type' => $type, 'description' => 'Standard '.strtolower($name).'.', 'is_active' => true]);
            foreach ($items as $n => [$sec, $text, $crit]) {
                ChecklistItem::create(['template_id' => $t->id, 'section' => $sec, 'text' => $text, 'critical' => (bool) $crit, 'sort' => $n]);
            }
            $tpl[$name] = $t;
        }
        // completed inspections with scores
        $runs = [['Forklift Pre-Shift Check', 'Loading Dock', 0, [3]], ['Forklift Pre-Shift Check', 'Loading Dock', 1, []], ['Weekly Fire Safety Inspection', 'Assembly Line A', 2, []], ['Housekeeping / 5S Audit', 'Warehouse Aisle 4', 5, [1, 2]], ['Machine Guarding Check', 'CNC Machine Shop', 8, [0]], ['Forklift Pre-Shift Check', 'Loading Dock', 3, []]];
        foreach ($runs as [$name, $zone, $ago, $fails]) {
            $t = $tpl[$name]->load('items');
            $insp = Inspection::create(['template_id' => $t->id, 'zone_id' => $this->z[$zone], 'performed_by' => $this->u['sup']->id, 'status' => 'completed', 'started_at' => $this->d($ago, 7), 'completed_at' => $this->d($ago, 8)]);
            $pass = $total = 0;
            foreach ($t->items as $k => $it) {
                $fail = in_array($k, $fails, true);
                InspectionResponse::create(['inspection_id' => $insp->id, 'item_id' => $it->id, 'result' => $fail ? 'fail' : 'pass', 'note' => $fail ? 'Found non-compliant; corrective action raised.' : null]);
                $w = $it->critical ? 3 : 1;
                $total += $w;
                $pass += $fail ? 0 : $w;
            }
            $insp->forceFill(['score' => (int) round($pass / $total * 100)])->saveQuietly();
        }
        foreach ([['Forklift Pre-Shift Check', 'Loading Dock', 'wrk', 'daily', 0], ['Weekly Fire Safety Inspection', 'Assembly Line A', 'sup', 'weekly', 4], ['Housekeeping / 5S Audit', 'Assembly Line B', 'anita', 'monthly', -2], ['Machine Guarding Check', 'CNC Machine Shop', 'vikram', 'monthly', 12]] as [$name, $zone, $owner, $freq, $due]) {
            InspectionSchedule::create(['template_id' => $tpl[$name]->id, 'zone_id' => $this->z[$zone], 'assigned_to' => $this->u[$owner]->id, 'frequency' => $freq, 'next_due' => now()->addDays($due)->toDateString(), 'is_active' => true]);
        }
    }

    private function permits(): void
    {
        $cl = fn (string $type, bool $all) => array_map(fn ($t) => ['text' => $t, 'checked' => $all], config("ehs.permit_checklists.$type"));
        $mk = function (string $type, string $title, string $zone, string $status, int $fromH, int $toH, string $by, ?string $appr, array $extra = []) use ($cl) {
            return Permit::create($extra + ['reference' => Ref::next('PTW', 'permits'), 'type' => $type, 'title' => $title, 'description' => $title.' — full scope per method statement.', 'hazards' => 'See linked risk assessment.', 'zone_id' => $this->z[$zone],
                'status' => $status, 'requested_by' => $this->u[$by]->id, 'approved_by' => $appr ? $this->u[$appr]->id : null, 'valid_from' => now()->addHours($fromH), 'valid_to' => now()->addHours($toH), 'ppe' => ['Face Shield', 'Safety Gloves'], 'checklist' => $cl($type, true)]);
        };
        $mk('hot_work', 'Weld repair on conveyor frame', 'Welding Bay', 'active', -2, 5, 'santosh', 'sup');
        $mk('hot_work', 'Cutting of redundant pipe supports', 'Welding Bay', 'pending', 1, 7, 'santosh', null);
        $mk('loto', 'Gearbox seal replacement — Line A', 'Assembly Line A', 'approved', 2, 6, 'sup', 'mgr');
        $mk('confined_space', 'Neutralisation tank T-2 inspection', 'Chemical Storage', 'draft', 24, 30, 'arun', null, ['gas_readings' => ['o2' => 20.8, 'lel' => 0, 'h2s' => 1, 'co' => 4]]);
        $mk('work_at_height', 'Scaffold repair level 3', 'Construction Block C', 'closed', -30, -22, 'suresh', 'mgr', ['closed_at' => $this->d(21), 'closeout_notes' => 'Work complete, area cleared, scaffold re-tagged.']);
    }

    private function risk(): void
    {
        foreach ([['Welding repair on conveyor frame', 'Welding Bay', 'santosh', 40, 'approved', 140], ['Working at height — scaffold inspection and repair', 'Construction Block C', 'suresh', 200, 'approved', -15], ['Decanting sulphuric acid to the day tank', 'Chemical Storage', 'arun', 5, 'draft', 90], ['Forklift loading at the dock', 'Loading Dock', 'wrk', 60, 'approved', 120]] as [$task, $zone, $by, $ago, $status, $rev]) {
            $j = Fallbacks::jsa($task);
            $ra = RiskAssessment::create(['reference' => Ref::next('RA', 'risk_assessments', false), 'title' => $j['title'], 'task_description' => $task, 'zone_id' => $this->z[$zone], 'assessed_by' => $this->u[$by]->id, 'status' => $status,
                'approved_by' => $status === 'approved' ? $this->u['mgr']->id : null, 'review_date' => now()->addDays($rev)->toDateString(), 'ppe' => $j['ppe'], 'permits_required' => $j['permits_required'], 'emergency_notes' => $j['emergency_notes'], 'source' => 'demo']);
            foreach ($j['steps'] as $n => $s) {
                RiskStep::create(['risk_assessment_id' => $ra->id, 'sort' => $n] + $s);
            }
        }
    }

    private function registers(): void
    {
        $talks = [['PPE', 3, 'sup', 'Assembly Line A', ['sup', 'wrk', 'santosh']], ['Housekeeping slips and trips', 10, 'wrk', 'Loading Dock', ['wrk', 'arun']], ['Lockout tagout', 17, 'vikram', 'CNC Machine Shop', ['suresh', 'vikram']]];
        foreach ($talks as [$topic, $ago, $by, $zone, $att]) {
            $t = Fallbacks::toolbox($topic);
            $talk = ToolboxTalk::create(['zone_id' => $this->z[$zone], 'topic' => $t['title'], 'conducted_by' => $this->u[$by]->id, 'held_at' => $this->d($ago, 8), 'duration_min' => $t['duration_min'], 'key_points' => $t['key_points'], 'discussion' => $t['discussion'], 'quiz' => $t['quiz'], 'source' => 'demo']);
            $talk->attendees()->sync(collect($att)->map(fn ($k) => $this->u[$k]->id)->all());
        }
        $chem = [['Sulphuric acid 98%', '7664-93-9', ['Acid', 'Corrosive'], 'Chemical Storage', '200 L', '25 L carboys', 20], ['Sodium hydroxide 50%', '1310-73-2', ['Base', 'Corrosive'], 'Chemical Storage', '150 L', '25 L carboys', 38], ['Acetone', '67-64-1', ['Flammable', 'Irritant'], 'Chemical Storage', '60 L', '20 L drums', 14],
            ['Hydrogen peroxide 35%', '7722-84-1', ['Oxidizer', 'Corrosive'], 'Chemical Storage', '50 L', '25 L carboys', 35], ['Acetylene cylinders', '74-86-2', ['Compressed Gas', 'Flammable', 'Explosive'], 'Welding Bay', '6 cylinders', '40 L cylinders', 10], ['Oxygen cylinders', '7782-44-7', ['Compressed Gas', 'Oxidizer'], 'Welding Bay', '8 cylinders', '47 L cylinders', 10], ['High-speed diesel', '68334-30-5', ['Flammable', 'Environmental'], 'Warehouse Aisle 4', '500 L', '210 L drums', 22]];
        foreach ($chem as [$n, $cas, $cls, $zone, $q, $cont, $rev]) {
            $f = Fallbacks::chemical($n);
            $rv = now()->subMonths($rev);
            Chemical::create(['zone_id' => $this->z[$zone], 'name' => $n, 'cas_no' => $cas, 'hazard_classes' => $cls, 'quantity' => $q, 'container' => $cont, 'supplier' => 'Approved supplier', 'sds_revised_on' => $rv->toDateString(), 'sds_review_due' => $rv->copy()->addMonths(36)->toDateString(),
                'ppe' => $f['ppe'] ?? ['Safety Gloves'], 'storage_notes' => $f['storage_notes'] ?? null, 'first_aid' => $f['first_aid'] ?? null, 'spill_response' => $f['spill_response'] ?? null]);
        }
        $eq = [['ABC Fire Extinguisher 9 kg', 'Fire Extinguisher', 'Assembly Line A', 'FE-014', 75, 90], ['CO₂ Extinguisher 4.5 kg', 'Fire Extinguisher', 'Electrical Room', 'FE-021', 95, 90], ['First-Aid Kit — Main Floor', 'First-Aid Kit', 'Assembly Line B', 'FAK-03', 40, 90], ['First-Aid Kit — Warehouse', 'First-Aid Kit', 'Warehouse Aisle 4', 'FAK-07', 85, 90],
            ['Multi-gas detector (O₂/LEL/H₂S/CO)', 'Gas Detector', 'Chemical Storage', 'GD-102', 60, 180], ['Portable gas detector', 'Gas Detector', 'Welding Bay', 'GD-108', 170, 180], ['Full-body harness H-12', 'Safety Harness', 'Construction Block C', 'HAR-12', 100, 180], ['Full-body harness H-15', 'Safety Harness', 'Construction Block C', 'HAR-15', 200, 180],
            ['Eye wash station EW-02', 'Eye Wash Station', 'Chemical Storage', 'EW-02', 5, 7], ['Emergency lighting test', 'Emergency Lighting', 'Assembly Line A', 'EL-A', 30, 30]];
        foreach ($eq as [$n, $type, $zone, $sn, $ago, $int]) {
            $last = now()->subDays($ago);
            Equipment::create(['zone_id' => $this->z[$zone], 'name' => $n, 'type' => $type, 'serial_no' => $sn, 'last_inspected_on' => $last->toDateString(), 'interval_days' => $int, 'next_due_on' => $last->copy()->addDays($int)->toDateString(), 'assigned_to' => 'Priya Nair']);
        }
        foreach ([['Hard hats (Class E)', 'PPE-HH', 62, 80], ['Safety goggles', 'PPE-SG', 140, 100]] as [$n, $sn, $q, $min]) {
            Equipment::create(['zone_id' => $this->z['Warehouse Aisle 4'], 'name' => $n, 'type' => 'PPE Stock', 'serial_no' => $sn, 'last_inspected_on' => now()->subDays(30)->toDateString(), 'interval_days' => 365, 'next_due_on' => now()->addDays(335)->toDateString(), 'assigned_to' => 'Neha Joshi', 'quantity' => $q, 'min_quantity' => $min]);
        }
        foreach ([['Fire Evacuation', 150, 'Assembly Line A', 118, 262, 240, ['Exit B congested at peak', 'Alarm not audible in CNC Machine Shop']], ['Chemical Spill', 75, 'Chemical Storage', 14, 130, 180, []], ['Gas Leak', 230, 'Welding Bay', 22, 175, 200, ['Muster roll call took too long']]] as [$type, $ago, $zone, $p, $sec, $target, $findings]) {
            Drill::create(['type' => $type, 'held_at' => $this->d($ago, 11), 'zone_id' => $this->z[$zone], 'participants' => $p, 'evacuation_time_sec' => $sec, 'target_time_sec' => $target, 'conducted_by' => 'Priya Nair', 'observations' => 'Drill completed; see findings.', 'findings' => $findings]);
        }
        $c = fn ($kind, $name, $role, $phone, $notes = '') => EmergencyContact::create(compact('kind', 'name', 'role', 'phone', 'notes') + ['site_id' => $this->s1->id]);
        $c('contact', 'National Emergency Number', 'External', '112', 'Unified emergency response');
        $c('contact', 'Fire Brigade', 'External', '101');
        $c('contact', 'Ambulance', 'External', '102', 'Alternate: 108');
        $c('contact', 'Police', 'External', '100');
        $c('contact', 'EHS Manager — Priya Nair', 'Internal', 'Ext. 201', 'First point of contact for incidents');
        $c('contact', 'Security Control Room', 'Internal', 'Ext. 100', '24×7');
        $c('muster', 'Muster Point A — Main Gate Lawn', 'Muster point', '', 'Assembly Lines A and B, CNC Machine Shop');
        $c('muster', 'Muster Point B — North Parking', 'Muster point', '', 'Warehouse, Loading Dock, Chemical Storage');
        foreach ([['Factory Licence', 'Directorate of Industrial Safety & Health', 'Licence', 'FL/2024/0412', 210], ['Fire NOC', 'State Fire Services', 'Consent / NOC', 'FNOC-7781', 25], ['Boiler inspection certificate', 'Boiler Inspectorate', 'Certificate', 'BLR-3310', -12], ['Pollution Control Board — Consent to Operate', 'State Pollution Control Board', 'Consent / NOC', 'CTO-5590', 400],
            ['Lifting machines & tackle examination (Factories Act §29)', 'Competent person', 'Statutory Inspection', 'LMT-0098', 18], ['Electrical installation inspection', 'Electrical Inspectorate', 'Statutory Inspection', 'EI-4421', 90], ['Public liability insurance', 'Insurer', 'Insurance', 'PLI-88120', 75], ['Periodic medical examination of workers', 'Occupational health doctor', 'Statutory Inspection', 'MED-2026', 45]] as [$t, $a, $cat, $ref, $due]) {
            ComplianceItem::create(['site_id' => $this->s1->id, 'title' => $t, 'authority' => $a, 'category' => $cat, 'ref_no' => $ref, 'expires_on' => now()->addDays($due)->toDateString(), 'owner' => 'Priya Nair']);
        }
        foreach ([['BuildRight Scaffolding', 'Scaffolding', 'approved', 200, 4], ['ArcWeld Contract Services', 'Welding', 'approved', 15, 3], ['CleanTech Industrial Cleaning', 'Cleaning', 'pending', 365, null], ['VoltCare Electricals', 'Electrical', 'approved', -20, 5], ['FastHaul Logistics', 'Transport', 'suspended', 90, 2]] as [$co, $trade, $st, $ins, $rate]) {
            Contractor::create(['site_id' => $this->s1->id, 'company' => $co, 'trade' => $trade, 'status' => $st, 'insurance_expiry' => now()->addDays($ins)->toDateString(), 'induction_date' => now()->subDays(60)->toDateString(), 'safety_rating' => $rate, 'contact_name' => 'Site contact', 'phone' => '+91 90000 00000']);
        }
    }

    private function aiPhotos(): void
    {
        foreach ([['Welding Bay', 'PPE Check', 0], ['Chemical Storage', 'Housekeeping/5S', 1], ['Electrical Room', 'Fire & Electrical', 2], ['CNC Machine Shop', 'Machinery Guarding', 3]] as $n => [$zone, $type, $ago]) {
            $a = Fallbacks::photo($zone, $type, 0);
            $path = 'ai/seed-'.($n + 1).'.jpg';
            Storage::disk('local')->put($path, $this->scene($zone, $type));
            $ai = AiInspection::create(['zone_id' => $this->z[$zone], 'user_id' => $this->u['sup']->id, 'inspection_type' => $type, 'image_path' => $path, 'overall_score' => $a['overall_score'], 'risk_level' => $a['risk_level'], 'summary' => $a['summary'],
                'hazards' => $a['hazards'], 'positives' => $a['positives'], 'capa_map' => [], 'source' => 'demo']);
            $ai->forceFill(['created_at' => $this->d($ago * 2 + 1)])->saveQuietly();
        }
    }

    private function scene(string $title, string $sub): string
    {
        $im = imagecreatetruecolor(800, 600);
        for ($y = 0; $y < 600; $y++) {
            $c = imagecolorallocate($im, 30 + (int) ($y / 10), 41 + (int) ($y / 9), 59 + (int) ($y / 8));
            imageline($im, 0, $y, 800, $y, $c);
        }
        imagefilledrectangle($im, 90, 190, 310, 400, imagecolorallocate($im, 51, 65, 85));
        imagefilledrectangle($im, 360, 250, 510, 400, imagecolorallocate($im, 71, 85, 105));
        imagefilledrectangle($im, 560, 150, 700, 400, imagecolorallocate($im, 51, 65, 85));
        imagefilledrectangle($im, 0, 540, 800, 562, imagecolorallocate($im, 245, 158, 11));
        imagestring($im, 5, 40, 40, 'DEMO PHOTO - '.$title, imagecolorallocate($im, 255, 255, 255));
        imagestring($im, 4, 40, 70, $sub, imagecolorallocate($im, 245, 158, 11));
        ob_start();
        imagejpeg($im, null, 80);
        imagedestroy($im);

        return (string) ob_get_clean();
    }

    private function workHours(): void
    {
        for ($m = 0; $m < 12; $m++) {
            WorkHour::create(['site_id' => $this->s1->id, 'month' => now()->subMonths($m)->startOfMonth()->toDateString(), 'hours' => 46000 + random_int(-2500, 2500)]);
            WorkHour::create(['site_id' => $this->s2->id, 'month' => now()->subMonths($m)->startOfMonth()->toDateString(), 'hours' => 17500 + random_int(-1200, 1200)]);
        }
    }
}
