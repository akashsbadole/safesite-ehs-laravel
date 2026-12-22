<?php

namespace App\Services\Ai;

use App\Support\Score;

/** Offline, rule-based equivalents of every AI task so the product is fully usable without an API key. */
class Fallbacks
{
    private static function h(string $title, string $cat, string $sev, string $desc, string $std, array $actions, array $ppe): array
    {
        return ['title' => $title, 'category' => $cat, 'severity' => $sev, 'description' => $desc, 'standard' => $std, 'actions' => $actions, 'ppe' => $ppe];
    }

    public static function photo(string $zone, string $type, int $variant = 0): array
    {
        $lib = [
            'PPE Check' => [
                self::h('Hard hat not worn in overhead-work area', 'PPE Violation', 'high', 'A worker operates beneath an overhead crane path with no head protection; the hard hat hangs on a nearby rail.', 'OSHA 29 CFR 1910.135; ISO 45001 §8.1.2; Factories Act 1948 §7A', ['Stop the task and move the worker out of the drop zone', 'Issue and fit an approved hard hat', 'Add a PPE-zone sign at the entry'], ['Hard Hat', 'Safety Boots']),
                self::h('No eye/face protection during grinding', 'PPE Violation', 'high', 'Operator is using an angle grinder with visible sparks and no goggles or face shield.', 'OSHA 29 CFR 1910.133; Factories Act 1948 §35', ['Stop grinding immediately', 'Provide goggles plus face shield', 'Install a spark screen'], ['Safety Goggles', 'Face Shield', 'Safety Gloves']),
                self::h('Missing hearing protection near press', 'PPE Violation', 'medium', 'Two operators stand next to a running press without ear defenders and no noise-zone signage.', 'OSHA 29 CFR 1910.95', ['Issue ear plugs or muffs', 'Post mandatory hearing-protection signs', 'Schedule a noise survey'], ['Ear Protection']),
            ],
            'Housekeeping/5S' => [
                self::h('Pallets stored in walkway', 'Slip/Trip/Fall', 'medium', 'Stacked pallets and loose strapping narrow the pedestrian walkway to under one metre.', 'OSHA 29 CFR 1910.22; Factories Act 1948 §32', ['Move pallets to the marked bay', 'Re-paint walkway lines', 'Add walkway check to daily 5S round'], ['Safety Boots']),
                self::h('Oil spill beside machine base', 'Chemical/Spill', 'high', 'A glossy oil pool spreads from the machine base across the aisle with no cone or absorbent.', 'OSHA 29 CFR 1910.22(a)(2)', ['Cordon off the area', 'Apply absorbent and dispose as oily waste', 'Repair the leak and fit a drip tray'], ['Safety Gloves', 'Safety Boots']),
                self::h('Emergency exit partly blocked', 'Blocked Exit', 'high', 'Cartons are stacked against the fire-exit door, leaving less than half the width clear.', 'OSHA 29 CFR 1910.37; Factories Act 1948 §38; NBC 2016 Part 4', ['Clear all material from the exit', 'Paint a hatched no-storage zone', 'Add to shift-start checks'], []),
            ],
            'Fire & Electrical' => [
                self::h('Exposed conductors at open panel', 'Electrical', 'critical', 'A distribution panel door is open with bare conductors visible and no danger signage.', 'OSHA 29 CFR 1910.303; IS 732:2019', ['Restrict access with a barrier', 'Electrician to isolate, insulate and close the panel', 'Fit door interlock and signage'], ['Safety Gloves', 'Face Shield']),
                self::h('Fire extinguisher obstructed', 'Fire Hazard', 'high', 'The wall-mounted extinguisher is partly hidden behind stacked boxes.', 'OSHA 29 CFR 1910.157; Factories Act 1948 §38', ['Clear a 1 m access zone', 'Mark the floor and add a sign', 'Check gauge and tag'], []),
                self::h('Daisy-chained extension strips', 'Electrical', 'high', 'Several power strips are chained to feed multiple machines, one cable runs through a damp area.', 'OSHA 29 CFR 1910.305; IS 732:2019', ['Unplug and redistribute loads', 'Install fixed outlets with RCCB', 'Replace damaged cabling'], ['Safety Gloves']),
            ],
            'Machinery Guarding' => [
                self::h('Belt-drive guard missing', 'Machine Guarding', 'critical', 'The belt and pulley drive is fully exposed; the removed guard leans against a wall.', 'OSHA 29 CFR 1910.219; Factories Act 1948 §21', ['Stop and lock out the machine', 'Refit the fixed guard', 'Verify before release to production'], ['Safety Gloves', 'Safety Goggles']),
                self::h('Emergency stop not within reach', 'Machine Guarding', 'high', 'The E-stop button is hidden behind material stacked at the operator station.', 'OSHA 29 CFR 1910.212; ISO 13850', ['Clear the E-stop area', 'Test the E-stop', 'Add a clear identification plate'], []),
                self::h('Maintenance without lockout tags', 'Machine Guarding', 'high', 'A technician works inside the machine envelope while the isolator shows no lock or tag.', 'OSHA 29 CFR 1910.147; Factories Act 1948 §22', ['Halt the job and apply personal lock and tag', 'Verify zero energy', 'Retrain crew on LOTO'], ['Safety Gloves', 'Safety Goggles']),
            ],
            'Height/Scaffolding' => [
                self::h('Work at height without harness', 'Work at Height', 'critical', 'A worker is on an elevated platform edge without a harness or anchored lanyard.', 'OSHA 29 CFR 1926.501; BOCW Central Rules 1998', ['Bring the worker down immediately', 'Issue a harness and anchor point', 'Issue a work-at-height permit'], ['Safety Harness', 'Hard Hat', 'Safety Boots']),
                self::h('Scaffold missing guardrails and toe boards', 'Work at Height', 'high', 'The upper scaffold level has no mid-rail or toe board and tools lie on the platform.', 'OSHA 29 CFR 1926.451; IS 3696', ['Tag the scaffold out of use', 'Install top-rail, mid-rail and toe boards', 'Competent-person inspection tag'], ['Hard Hat', 'Safety Harness']),
                self::h('Ladder not secured', 'Work at Height', 'medium', 'An extension ladder leans at a steep angle with no tie-off and uneven footing.', 'OSHA 29 CFR 1926.1053', ['Re-set at 4:1 angle', 'Tie off or assign a footer'], ['Hard Hat', 'Safety Boots']),
            ],
        ];
        $set = $lib[$type] ?? $lib['PPE Check'];
        $seed = abs(crc32($zone.$type)) + $variant;
        $take = 2 + ($seed % 2);
        $hazards = [];
        for ($i = 0; $i < $take; $i++) {
            $h = $set[($seed + $i) % count($set)];
            $h['description'] .= " (Sample analysis — {$zone})";
            $hazards[$h['title']] = $h;
        }
        $hazards = array_values($hazards);
        $score = Score::fromHazards($hazards);

        return [
            'overall_score' => $score, 'risk_level' => Score::risk($score, $hazards),
            'summary' => "Sample analysis for {$zone} ({$type}): ".count($hazards).' hazard(s) identified. Add an AI key in Settings to analyse real photos.',
            'hazards' => $hazards, 'positives' => ['Walkway floor markings are visible', 'Warning signage present at the entrance'],
        ];
    }

    public static function rca(string $desc): array
    {
        $t = strtolower($desc);
        $has = fn (string ...$k) => (bool) array_filter($k, fn ($x) => str_contains($t, $x));
        $set = match (true) {
            $has('forklift', 'vehicle', 'reverse', 'truck', 'pedestrian') => ['Process / Procedure', ['A vehicle and a pedestrian came into close contact', 'They shared the same path with no separation', 'Pedestrian routes were not segregated or marked', 'Traffic management was never risk-assessed here'], 'No segregated pedestrian route or traffic management plan for the shared area.', ['Worn floor markings', 'Blind corners'], ['Barricade and mark a pedestrian walkway', 'Install convex mirrors and blue-spot lights', 'Brief all operators and staff'], ['Add traffic management to the annual risk assessment', 'Include floor markings in the repaint schedule']],
            $has('fall', 'height', 'scaffold', 'ladder', 'dropped', 'platform') => ['Environment / Housekeeping', ['A person or object fell from height', 'The edge was unprotected', 'Edge protection was removed or never installed', 'The permit did not verify edge protection'], 'Edge protection and tool tethering were not verified before work began.', ['Time pressure', 'No competent-person inspection tag'], ['Fit guardrails and toe boards before work resumes', 'Issue tool lanyards and set an exclusion zone'], ['Make edge protection a mandatory permit check', 'Daily scaffold inspection']],
            $has('chemical', 'acid', 'spill', 'leak', 'fume', 'vapour') => ['Equipment / Machinery', ['Chemical escaped its container', 'The container or fitting failed', 'It was not inspected or replaced on schedule', 'No preventive-maintenance plan for containers and lines'], 'No scheduled inspection of chemical containers, fittings and secondary containment.', ['No bund or drip tray', 'Spill kit not at point of use'], ['Contain and neutralise per the SDS', 'Move product to a bunded container'], ['Weekly container inspection checklist', 'Bunds and spill kits at every storage point']],
            $has('electric', 'shock', 'panel', 'wire', 'cable', 'spark') => ['Design / Engineering', ['Contact or near-contact with a live part', 'The live part was exposed', 'The enclosure was open or damaged', 'No interlock or inspection regime for the panel'], 'Electrical enclosures lack interlocks and a periodic inspection regime.', ['Unauthorised access', 'Missing danger signs'], ['De-energise and repair or close the enclosure', 'Restrict access to authorised persons'], ['Quarterly thermographic and visual inspection', 'Fit door interlocks and signage']],
            $has('guard', 'machine', 'interlock', 'cut', 'finger', 'press', 'bypass') => ['Management / Supervision', ['A person contacted a hazardous machine part', 'A guard or interlock was missing or bypassed', 'Bypassing was easier than following the process', 'Production pressure and weak supervision allowed it'], 'Guards and interlocks can be bypassed and supervision does not check them.', ['Cycle-time targets', 'Operator not trained on the safe method'], ['Restore and test the guard or interlock', 'Retrain operator and supervisor'], ['Tamper-resistant interlocks', 'Weekly supervisor guard audit']],
            default => ['Process / Procedure', ['The event occurred as described', 'A safe step was skipped or unavailable', 'The procedure does not cover this situation', 'The task was not risk-assessed after changes'], 'The task procedure and risk assessment do not cover this scenario.', ['Supervision and training coverage to be confirmed on site'], ['Make the area safe and brief the team', 'Review and update the procedure'], ['Add the task to the risk register', 'Share learnings in the next toolbox talk']],
        };

        return ['root_cause_category' => $set[0], 'whys' => $set[1], 'root_cause' => $set[2], 'contributing_factors' => $set[3], 'corrective_actions' => $set[4], 'preventive_actions' => $set[5]];
    }

    private static function st(string $step, string $hazard, string $cons, int $l, int $s, array $controls, int $rl, int $rs): array
    {
        return ['step' => $step, 'hazard' => $hazard, 'consequence' => $cons, 'likelihood' => $l, 'severity' => $s,
            'controls' => array_map(fn ($c) => ['level' => $c[0], 'text' => $c[1]], $controls), 'residual_likelihood' => $rl, 'residual_severity' => $rs];
    }

    public static function jsa(string $task): array
    {
        $t = strtolower($task);
        $has = fn (string ...$k) => (bool) array_filter($k, fn ($x) => str_contains($t, $x));
        if ($has('weld', 'cutting', 'grind', 'hot work')) {
            return ['title' => 'Hot work — welding / cutting / grinding', 'ppe' => ['Face Shield', 'Safety Gloves', 'Safety Boots', 'Respirator', 'Ear Protection'], 'permits_required' => ['Hot Work Permit'], 'emergency_notes' => 'Extinguisher within reach, fire watch for 30 minutes after work, first-aid kit and eye wash nearby.', 'steps' => [
                self::st('Prepare area and equipment', 'Combustibles near the work zone', 'Fire or explosion', 3, 5, [['Elimination', 'Remove combustibles within 11 m or use a welding bay'], ['Engineering', 'Fit welding screens and fire blankets'], ['Administrative', 'Hot Work Permit and fire watch']], 1, 4),
                self::st('Strike arc / start cutting', 'UV radiation and sparks', 'Arc eye, burns', 4, 3, [['Engineering', 'Welding curtains for passers-by'], ['PPE', 'Welding helmet, gauntlet gloves, FR clothing']], 2, 2),
                self::st('Work in poorly ventilated spot', 'Metal fume build-up', 'Respiratory illness', 3, 4, [['Engineering', 'Local exhaust ventilation'], ['PPE', 'Respirator rated for welding fume']], 2, 3),
                self::st('Cool-down and clean-up', 'Smouldering residue', 'Delayed fire, burns', 2, 4, [['Administrative', 'Fire watch for 30 minutes; inspect before sign-off']], 1, 3),
            ]];
        }
        if ($has('height', 'scaffold', 'roof', 'ladder', 'tower')) {
            return ['title' => 'Work at height', 'ppe' => ['Safety Harness', 'Hard Hat', 'Safety Boots', 'Safety Gloves'], 'permits_required' => ['Work at Height Permit'], 'emergency_notes' => 'Rescue plan for a suspended worker must be in place before starting.', 'steps' => [
                self::st('Erect / inspect access equipment', 'Unstable or incomplete scaffold', 'Collapse, fall', 3, 5, [['Engineering', 'Certified scaffold with base plates, guardrails, toe boards'], ['Administrative', 'Competent person inspects and tags each shift']], 1, 4),
                self::st('Climb to working level', 'Slips on ladder or platform', 'Fall, fractures', 3, 4, [['Engineering', 'Stair tower instead of ladders'], ['Administrative', 'Three-point contact, no carrying loads']], 2, 3),
                self::st('Perform task at height', 'Edge exposure, dropped tools', 'Fatal fall, struck-by', 4, 5, [['Engineering', 'Guardrails and toe boards'], ['Administrative', 'Exclusion zone below, tool lanyards'], ['PPE', 'Full-body harness anchored to rated point']], 2, 4),
            ]];
        }
        if ($has('confined', 'tank', 'vessel', 'pit', 'manhole')) {
            return ['title' => 'Confined space entry', 'ppe' => ['Safety Harness', 'Hard Hat', 'Respirator', 'Safety Gloves', 'Safety Boots'], 'permits_required' => ['Confined Space Entry Permit', 'LOTO'], 'emergency_notes' => 'Attendant stays outside; no rescuer enters without breathing apparatus.', 'steps' => [
                self::st('Isolate and lock out', 'Accidental inflow or energisation', 'Engulfment, crushing', 3, 5, [['Elimination', 'Blank or disconnect process lines'], ['Administrative', 'LOTO with verification']], 1, 4),
                self::st('Test and ventilate atmosphere', 'Low oxygen, toxic or flammable gas', 'Asphyxiation, explosion', 4, 5, [['Engineering', 'Forced ventilation'], ['Administrative', 'Calibrated 4-gas test before and during entry']], 1, 5),
                self::st('Enter and work', 'Entrapment, heat stress', 'Injury, collapse', 3, 4, [['Administrative', 'Attendant with radio, time-limited entries'], ['PPE', 'Harness with retrieval line']], 2, 3),
            ]];
        }
        if ($has('acid', 'chemical', 'solvent', 'decant', 'caustic', 'spill')) {
            return ['title' => 'Chemical handling and decanting', 'ppe' => ['Safety Goggles', 'Face Shield', 'Safety Gloves', 'Respirator', 'Safety Boots'], 'permits_required' => [], 'emergency_notes' => 'Eye wash and safety shower within 10 seconds; spill kit at point of use; SDS available.', 'steps' => [
                self::st('Check SDS and prepare area', 'Unknown hazards, incompatible materials nearby', 'Violent reaction, exposure', 3, 4, [['Substitution', 'Use a less hazardous product'], ['Administrative', 'Read the SDS; remove incompatibles']], 1, 3),
                self::st('Transfer / decant', 'Splash and vapour release', 'Burns, inhalation injury', 4, 4, [['Engineering', 'Closed transfer pumps and drip trays'], ['PPE', 'Goggles, face shield, chemical gloves and apron']], 2, 3),
                self::st('Respond to a spill', 'Uncontrolled spread', 'Exposure, environmental damage', 3, 4, [['Administrative', 'Spill kit and trained responders'], ['Engineering', 'Drain covers near storage']], 2, 3),
            ]];
        }
        if ($has('forklift', 'lifting', 'crane', 'loading', 'pallet')) {
            return ['title' => 'Forklift and material handling', 'ppe' => ['Hard Hat', 'High-Vis Vest', 'Safety Boots'], 'permits_required' => [], 'emergency_notes' => 'Stop all traffic after any collision; report all near-misses.', 'steps' => [
                self::st('Pre-shift forklift check', 'Faulty brakes, horn or forks', 'Collision, load drop', 3, 4, [['Administrative', 'Daily checklist; tag out defective trucks']], 1, 3),
                self::st('Travel through shared aisles', 'Pedestrian and truck interaction', 'Struck-by injury', 4, 5, [['Engineering', 'Segregated walkways, mirrors, blue-spot lights'], ['Administrative', 'Speed limit, horn at junctions, trained operators']], 2, 4),
                self::st('Lift and stack loads', 'Unstable or overloaded pallets', 'Load fall, tip-over', 3, 5, [['Engineering', 'Racking with capacity plates'], ['Administrative', 'Check load weight and stability']], 1, 4),
            ]];
        }
        if ($has('electric', 'panel', 'loto', 'lockout', 'maintenance', 'repair', 'machine')) {
            return ['title' => 'Electrical / machine maintenance', 'ppe' => ['Safety Gloves', 'Safety Goggles', 'Safety Boots', 'Face Shield'], 'permits_required' => ['LOTO'], 'emergency_notes' => 'Know the emergency isolator locations; CPR-trained person on shift.', 'steps' => [
                self::st('Isolate energy sources', 'Unexpected energisation', 'Shock, amputation', 4, 5, [['Elimination', 'De-energise rather than work live'], ['Administrative', 'Personal lock and tag, try-start to verify']], 1, 4),
                self::st('Open guards / panels', 'Exposed conductors and moving parts', 'Shock, entanglement', 3, 5, [['Engineering', 'Interlocked guards'], ['PPE', 'Insulated gloves and face shield']], 1, 4),
                self::st('Restore and test', 'Premature re-energising', 'Injury to others', 2, 5, [['Administrative', 'Clear area, locks removed only by owner, notify team']], 1, 4),
            ]];
        }

        return ['title' => mb_substr(trim($task), 0, 80) ?: 'General task risk assessment', 'ppe' => ['Safety Boots', 'Safety Gloves', 'Safety Goggles'], 'permits_required' => [], 'emergency_notes' => 'Review the emergency plan; know the nearest exit, first-aid kit and extinguisher.', 'steps' => [
            self::st('Prepare the task and area', 'Cluttered or unfamiliar work area', 'Slip, trip or fall', 3, 3, [['Engineering', 'Clear and mark a safe work area'], ['Administrative', 'Pre-task briefing']], 1, 2),
            self::st('Carry out the main activity', 'Task-specific hazards (identify with the crew)', 'Injury', 3, 4, [['Substitution', 'Use a safer tool or method'], ['Administrative', 'Competent workers, supervision, written method']], 2, 3),
            self::st('Complete and clean up', 'Waste, tools left in place', 'Trip hazards', 2, 3, [['Administrative', 'Housekeeping before sign-off']], 1, 2),
        ]];
    }

    public static function toolbox(string $topic): array
    {
        $t = strtolower($topic);
        $has = fn (string ...$k) => (bool) array_filter($k, fn ($x) => str_contains($t, $x));
        $q = fn (string $q, array $o, int $a) => ['q' => $q, 'options' => $o, 'answer_index' => $a];
        $mk = fn (string $title, array $kp, array $disc, array $quiz) => ['title' => $title, 'duration_min' => 10, 'key_points' => $kp, 'discussion' => $disc, 'quiz' => $quiz];
        if ($has('ppe', 'protective')) {
            return $mk('Using PPE correctly', ['PPE is the last line of defence — fix the hazard first', 'Check for damage before every use', 'Match PPE to the task', 'Replace worn or expired PPE immediately'], ['Which PPE is hardest to wear all shift, and why?', 'When did you last see damaged PPE in use?'], [$q('When should PPE be replaced?', ['Only at year end', 'When damaged, worn or expired', 'When a supervisor is watching'], 1)]);
        }
        if ($has('slip', 'trip', 'housekeeping', '5s')) {
            return $mk('Housekeeping: stop slips and trips', ['Keep walkways and exits clear', 'Clean spills immediately and mark wet floors', 'Return tools to their place', 'Report damaged flooring or lighting'], ['Where does material usually block the walkway?', 'What stops us cleaning a spill right away?'], [$q('You see an oil spill. First action?', ['Walk around it', 'Cordon it off and clean or report it', 'Ignore it'], 1)]);
        }
        if ($has('loto', 'lockout', 'isolation')) {
            return $mk('Lockout / Tagout basics', ['Every authorised person uses a personal lock and tag', 'Verify zero energy with a try-start', 'Only the person who applied a lock may remove it', 'Release or restrain stored energy'], ['What energy sources does our busiest machine have?', 'What if you find a lock without a name?'], [$q('Who may remove your lockout lock?', ['Any supervisor', 'Only you', 'Anyone after shift'], 1)]);
        }
        if ($has('height', 'ladder', 'scaffold')) {
            return $mk('Working at height', ['Guardrails first, harness second', 'Inspect ladders and scaffold tags before use', 'Three points of contact on a ladder', 'Keep the zone below clear'], ['Which jobs here involve work above 1.8 m?', 'Who is our trained rescuer?'], [$q('Which control comes first?', ['Harness', 'Edge protection / guardrails', 'Warning tape'], 1)]);
        }
        if ($has('chemical', 'hazmat', 'acid', 'solvent', 'sds')) {
            return $mk('Safe chemical handling', ['Read the SDS and label before use', 'Never mix chemicals unless the procedure says so', 'Use the right gloves, goggles and face shield', 'Know where the eye wash, shower and spill kit are'], ['Which chemicals do we use without having read the SDS?', 'Walk through our spill response in 60 seconds.'], [$q('First action for a splash in the eye?', ['Rub it', 'Flush at the eye wash for 15 minutes and get help', 'Wait and see'], 1)]);
        }
        if ($has('forklift', 'vehicle', 'traffic', 'pedestrian')) {
            return $mk('Forklift and pedestrian safety', ['Pedestrians use marked walkways only', 'Operators sound the horn at junctions', 'Make eye contact before crossing a truck path', 'Never walk under raised forks'], ['Where are our blind corners?', 'What would make walkways easier to follow?'], [$q('Before crossing a truck path you should…', ['Hurry across', 'Make eye contact with the operator', 'Assume they see you'], 1)]);
        }
        if ($has('fire', 'extinguisher', 'evacuat')) {
            return $mk('Fire safety and evacuation', ['Know two exits and the muster point', 'Never block extinguishers or exits', 'PASS: Pull, Aim, Squeeze, Sweep — only if safe', 'Raise the alarm first'], ['Where is the nearest extinguisher and what type?', 'What would delay our evacuation?'], [$q('First action on discovering a fire?', ['Take photos', 'Raise the alarm', 'Search for the cause'], 1)]);
        }

        return $mk(trim($topic) ?: 'Safety awareness', ['Stop and think before starting the task', 'Report hazards and near-misses immediately', 'Use the correct PPE and follow the procedure', 'Stop work if conditions change'], ['What is the biggest risk in our work this week?', 'What is one thing we can improve today?'], [$q('If a task feels unsafe you should…', ['Carry on quickly', 'Stop work and tell your supervisor', 'Ask a colleague to do it'], 1)]);
    }

    public static function chemical(string $name): ?array
    {
        $n = strtolower($name);
        $lib = [
            'sulphuric' => [['Acid', 'Corrosive', 'Health Hazard'], ['Safety Goggles', 'Face Shield', 'Safety Gloves', 'Safety Boots'], 'Bunded acid area away from bases, organics and metals. Always add acid to water.', 'Flush skin/eyes with water for 15 minutes; seek medical help.', 'Contain with acid-spill absorbent; neutralise with sodium bicarbonate; avoid water jets.', ['Bases', 'Organic solvents', 'Oxidisers', 'Metals']],
            'sulfuric' => [['Acid', 'Corrosive', 'Health Hazard'], ['Safety Goggles', 'Face Shield', 'Safety Gloves', 'Safety Boots'], 'Bunded acid area away from bases and organics.', 'Flush with water for 15 minutes; seek medical help.', 'Contain and neutralise; avoid water jets.', ['Bases', 'Organic solvents', 'Oxidisers']],
            'sodium hydroxide' => [['Base', 'Corrosive'], ['Safety Goggles', 'Face Shield', 'Safety Gloves', 'Safety Boots'], 'Dry closed containers in a bunded alkali area, away from acids and aluminium.', 'Flush skin and eyes for 15 minutes; urgent medical help.', 'Contain, neutralise with weak acid, collect as labelled waste.', ['Acids', 'Aluminium / zinc']],
            'acetone' => [['Flammable', 'Irritant'], ['Safety Goggles', 'Safety Gloves'], 'Flammable cabinet away from ignition sources and oxidisers; keep containers closed.', 'Fresh air; flush eyes for 15 minutes; wash skin.', 'Remove ignition sources, ventilate, absorb with inert material.', ['Oxidisers', 'Strong acids']],
            'peroxide' => [['Oxidizer', 'Corrosive', 'Health Hazard'], ['Safety Goggles', 'Face Shield', 'Safety Gloves'], 'Cool, vented containers away from flammables, metals and organics.', 'Flush with water for 15 minutes; medical help.', 'Dilute with plenty of water; never return spilled material to the container.', ['Flammables', 'Organics', 'Metals']],
            'diesel' => [['Flammable', 'Environmental', 'Health Hazard'], ['Safety Gloves', 'Safety Goggles', 'Safety Boots'], 'Bunded tank or drums away from ignition; earth during transfer.', 'Wash skin with soap; do not induce vomiting.', 'Stop source, bund drains, absorb with oil pads.', ['Oxidisers']],
            'acetylene' => [['Compressed Gas', 'Flammable', 'Explosive'], ['Safety Gloves', 'Safety Goggles', 'Safety Boots'], 'Upright, secured, ventilated, ≥6 m from oxygen or behind a fire wall.', 'Fresh air; medical help if symptoms persist.', 'Close valve if safe, ventilate, evacuate for a major leak.', ['Oxygen', 'Copper alloys']],
            'oxygen' => [['Compressed Gas', 'Oxidizer'], ['Safety Gloves', 'Safety Boots'], 'Upright, secured, free of oil and grease; 6 m from fuel gases.', 'Not toxic; treat burns normally.', 'Ventilate and remove combustibles.', ['Flammable gases', 'Oils and grease']],
            'ammonia' => [['Toxic', 'Corrosive', 'Environmental'], ['Respirator', 'Safety Goggles', 'Safety Gloves'], 'Ventilated area away from acids and halogens; gas detection recommended.', 'Fresh air; flush eyes and skin 15 minutes; medical help.', 'Evacuate downwind, ventilate, knock down vapour with water spray if trained.', ['Acids', 'Halogens']],
        ];
        foreach ($lib as $k => $v) {
            if (str_contains($n, $k)) {
                return ['hazard_classes' => $v[0], 'ppe' => $v[1], 'storage_notes' => $v[2], 'first_aid' => $v[3], 'spill_response' => $v[4], 'incompatible_with' => $v[5], 'notes' => 'Offline library entry — verify against the supplier SDS.'];
            }
        }

        return null;
    }
}
