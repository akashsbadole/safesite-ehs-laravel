<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function site(Blueprint $t, bool $zone = true): void
    {
        $t->unsignedBigInteger('site_id')->nullable()->index();
        if ($zone) {
            $t->unsignedBigInteger('zone_id')->nullable()->index();
        }
    }

    public function up(): void
    {
        Schema::create('sites', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code')->unique();
            $t->string('address')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('zones', function (Blueprint $t) {
            $t->id();
            $this->site($t, false);
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('auditable_type')->nullable();
            $t->unsignedBigInteger('auditable_id')->nullable();
            $t->string('action');
            $t->json('changes')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index(['auditable_type', 'auditable_id']);
        });
        Schema::create('attachments', function (Blueprint $t) {
            $t->id();
            $t->morphs('attachable');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('path');
            $t->string('original_name');
            $t->string('mime')->nullable();
            $t->unsignedBigInteger('size')->default(0);
            $t->string('caption')->nullable();
            $t->timestamps();
        });
        Schema::create('comments', function (Blueprint $t) {
            $t->id();
            $t->morphs('commentable');
            $t->unsignedBigInteger('user_id');
            $t->text('body');
            $t->timestamps();
        });
        Schema::create('api_tokens', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('name');
            $t->string('token_hash', 64)->unique();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
        Schema::create('work_hours', function (Blueprint $t) {
            $t->id();
            $this->site($t, false);
            $t->date('month');
            $t->decimal('hours', 12, 1);
            $t->timestamps();
        });

        Schema::create('incidents', function (Blueprint $t) {
            $t->id();
            $this->site($t);
            $t->string('reference')->unique();
            $t->string('type');
            $t->string('severity')->default('medium');
            $t->string('status')->default('reported');
            $t->dateTime('occurred_at');
            $t->unsignedBigInteger('reported_by')->nullable();
            $t->string('title');
            $t->text('description');
            $t->text('immediate_action')->nullable();
            $t->string('injured_person')->nullable();
            $t->string('body_part')->nullable();
            $t->unsignedInteger('lost_days')->default(0);
            $t->boolean('is_recordable')->default(false);
            $t->text('witnesses')->nullable();
            $t->string('root_cause_category')->nullable();
            $t->json('whys')->nullable();
            $t->text('root_cause')->nullable();
            $t->text('contributing_factors')->nullable();
            $t->unsignedBigInteger('investigator_id')->nullable();
            $t->date('investigation_due')->nullable();
            $t->dateTime('closed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('capas', function (Blueprint $t) {
            $t->id();
            $this->site($t);
            $t->string('reference')->unique();
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('category')->nullable();
            $t->string('severity')->default('medium');
            $t->string('status')->default('open');
            $t->nullableMorphs('source');
            $t->unsignedBigInteger('assigned_to')->nullable()->index();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->date('due_date');
            $t->json('actions')->nullable();
            $t->dateTime('completed_at')->nullable();
            $t->unsignedBigInteger('verified_by')->nullable();
            $t->dateTime('verified_at')->nullable();
            $t->text('closure_notes')->nullable();
            $t->timestamps();
        });
        Schema::create('observations', function (Blueprint $t) {
            $t->id();
            $this->site($t);
            $t->string('type');
            $t->string('category')->nullable();
            $t->text('description');
            $t->text('action_taken')->nullable();
            $t->string('severity')->default('low');
            $t->string('status')->default('open');
            $t->unsignedBigInteger('reported_by')->nullable();
            $t->dateTime('observed_at');
            $t->timestamps();
        });

        Schema::create('checklist_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('type')->default('inspection');
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('checklist_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('template_id')->index();
            $t->string('section')->nullable();
            $t->string('text');
            $t->boolean('critical')->default(false);
            $t->unsignedInteger('sort')->default(0);
        });
        Schema::create('inspections', function (Blueprint $t) {
            $t->id();
            $this->site($t);
            $t->unsignedBigInteger('template_id')->index();
            $t->unsignedBigInteger('schedule_id')->nullable();
            $t->unsignedBigInteger('performed_by')->nullable();
            $t->string('status')->default('in_progress');
            $t->unsignedInteger('score')->nullable();
            $t->text('notes')->nullable();
            $t->dateTime('started_at');
            $t->dateTime('completed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('inspection_responses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('inspection_id')->index();
            $t->unsignedBigInteger('item_id');
            $t->string('result')->nullable();
            $t->text('note')->nullable();
            $t->unsignedBigInteger('capa_id')->nullable();
            $t->timestamps();
        });
        Schema::create('inspection_schedules', function (Blueprint $t) {
            $t->id();
            $this->site($t);
            $t->unsignedBigInteger('template_id');
            $t->unsignedBigInteger('assigned_to')->nullable();
            $t->string('frequency');
            $t->date('next_due');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('permits', function (Blueprint $t) {
            $t->id();
            $this->site($t);
            $t->string('reference')->unique();
            $t->string('type');
            $t->string('status')->default('draft');
            $t->string('title');
            $t->text('description');
            $t->text('hazards')->nullable();
            $t->unsignedBigInteger('requested_by');
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->dateTime('valid_from');
            $t->dateTime('valid_to');
            $t->json('ppe')->nullable();
            $t->json('checklist')->nullable();
            $t->json('gas_readings')->nullable();
            $t->text('rejection_reason')->nullable();
            $t->text('closeout_notes')->nullable();
            $t->dateTime('closed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('risk_assessments', function (Blueprint $t) {
            $t->id();
            $this->site($t);
            $t->string('reference')->unique();
            $t->string('title');
            $t->text('task_description')->nullable();
            $t->unsignedBigInteger('assessed_by')->nullable();
            $t->string('status')->default('draft');
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->date('review_date');
            $t->json('ppe')->nullable();
            $t->json('permits_required')->nullable();
            $t->text('emergency_notes')->nullable();
            $t->string('source')->default('manual');
            $t->timestamps();
        });
        Schema::create('risk_steps', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('risk_assessment_id')->index();
            $t->unsignedInteger('sort')->default(0);
            $t->string('step');
            $t->text('hazard');
            $t->text('consequence')->nullable();
            $t->unsignedTinyInteger('likelihood');
            $t->unsignedTinyInteger('severity');
            $t->json('controls')->nullable();
            $t->unsignedTinyInteger('residual_likelihood');
            $t->unsignedTinyInteger('residual_severity');
        });

        Schema::create('courses', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->unsignedInteger('valid_months')->default(12);
            $t->text('description')->nullable();
            $t->timestamps();
        });
        Schema::create('training_records', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->unsignedBigInteger('course_id')->index();
            $t->date('completed_on');
            $t->date('expires_on');
            $t->string('certificate_no')->nullable();
            $t->string('trainer')->nullable();
            $t->timestamps();
        });
        Schema::create('training_requirements', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('course_id');
            $t->unique(['user_id', 'course_id']);
        });
        Schema::create('toolbox_talks', function (Blueprint $t) {
            $t->id();
            $this->site($t);
            $t->string('topic');
            $t->unsignedBigInteger('conducted_by')->nullable();
            $t->dateTime('held_at');
            $t->unsignedInteger('duration_min')->default(10);
            $t->json('key_points')->nullable();
            $t->json('discussion')->nullable();
            $t->json('quiz')->nullable();
            $t->text('notes')->nullable();
            $t->string('source')->default('manual');
            $t->timestamps();
        });
        Schema::create('toolbox_attendees', function (Blueprint $t) {
            $t->unsignedBigInteger('toolbox_talk_id');
            $t->unsignedBigInteger('user_id');
            $t->primary(['toolbox_talk_id', 'user_id']);
        });

        Schema::create('chemicals', function (Blueprint $t) {
            $t->id();
            $this->site($t);
            $t->string('name');
            $t->string('cas_no')->nullable();
            $t->json('hazard_classes')->nullable();
            $t->string('quantity')->nullable();
            $t->string('container')->nullable();
            $t->string('supplier')->nullable();
            $t->date('sds_revised_on')->nullable();
            $t->date('sds_review_due')->nullable();
            $t->json('ppe')->nullable();
            $t->text('storage_notes')->nullable();
            $t->text('first_aid')->nullable();
            $t->text('spill_response')->nullable();
            $t->timestamps();
        });
        Schema::create('equipment', function (Blueprint $t) {
            $t->id();
            $this->site($t);
            $t->string('name');
            $t->string('type');
            $t->string('serial_no')->nullable();
            $t->date('last_inspected_on');
            $t->unsignedInteger('interval_days')->default(90);
            $t->date('next_due_on');
            $t->string('assigned_to')->nullable();
            $t->unsignedInteger('quantity')->nullable();
            $t->unsignedInteger('min_quantity')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('equipment_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('equipment_id')->index();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->date('performed_on');
            $t->string('result')->default('pass');
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('drills', function (Blueprint $t) {
            $t->id();
            $this->site($t);
            $t->string('type');
            $t->dateTime('held_at');
            $t->unsignedInteger('participants')->default(0);
            $t->unsignedInteger('evacuation_time_sec')->nullable();
            $t->unsignedInteger('target_time_sec')->nullable();
            $t->string('conducted_by')->nullable();
            $t->text('observations')->nullable();
            $t->json('findings')->nullable();
            $t->timestamps();
        });
        Schema::create('emergency_contacts', function (Blueprint $t) {
            $t->id();
            $this->site($t, false);
            $t->string('kind')->default('contact');
            $t->string('name');
            $t->string('role')->nullable();
            $t->string('phone')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('compliance_items', function (Blueprint $t) {
            $t->id();
            $this->site($t, false);
            $t->string('title');
            $t->string('authority')->nullable();
            $t->string('category');
            $t->string('ref_no')->nullable();
            $t->date('issued_on')->nullable();
            $t->date('expires_on');
            $t->string('owner')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('contractors', function (Blueprint $t) {
            $t->id();
            $this->site($t, false);
            $t->string('company');
            $t->string('trade')->nullable();
            $t->string('contact_name')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->date('insurance_expiry')->nullable();
            $t->date('induction_date')->nullable();
            $t->string('status')->default('pending');
            $t->unsignedTinyInteger('safety_rating')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('ai_inspections', function (Blueprint $t) {
            $t->id();
            $this->site($t);
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('inspection_type');
            $t->string('image_path');
            $t->unsignedTinyInteger('overall_score');
            $t->string('risk_level');
            $t->text('summary')->nullable();
            $t->json('hazards')->nullable();
            $t->json('positives')->nullable();
            $t->json('capa_map')->nullable();
            $t->string('source')->default('ai');
            $t->string('model')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['ai_inspections', 'contractors', 'compliance_items', 'emergency_contacts', 'drills', 'equipment_logs', 'equipment', 'chemicals', 'toolbox_attendees', 'toolbox_talks', 'training_requirements', 'training_records', 'courses', 'risk_steps', 'risk_assessments', 'permits', 'inspection_schedules', 'inspection_responses', 'inspections', 'checklist_items', 'checklist_templates', 'observations', 'capas', 'incidents', 'work_hours', 'notifications', 'api_tokens', 'comments', 'attachments', 'audit_logs', 'settings', 'zones', 'sites'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
