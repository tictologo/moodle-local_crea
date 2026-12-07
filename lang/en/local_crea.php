<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings for local_crea.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accessdenied'] = 'You cannot perform this action.';
$string['cli_reconcile_help'] = 'Full reconciliation with the items admitted in Syllabus. Usage: php local/crea/cli/reconcile_syllabus.php';
$string['crea:configure'] = 'Configure CREA';
$string['crea:enable'] = 'Enable people by scope in CREA';
$string['crea:syncsyllabus'] = 'Synchronise admitted items from Syllabus';
$string['crea:view'] = 'Access CREA';
$string['func_di'] = 'Instructional designer';
$string['func_ev'] = 'Experiencia Virtual';
$string['func_expert'] = 'Disciplinary expert';
$string['func_leader'] = 'Scope leader';
$string['func_supervisor'] = 'Designated supervisor';
$string['indexintro'] = 'CREA manages the virtualisation of courses from the request to «Received as compliant by Virtual Experience».';
$string['indexnotready'] = 'This is an early development version: the management views are not available yet.';
$string['missing_assessment'] = 'The initial assessment of the DI is missing.';
$string['missing_dates'] = 'The planned start and the general commitment are missing.';
$string['missing_datesorder'] = 'The general commitment cannot come before the planned start.';
$string['missing_dependencies'] = 'The dependencies with their responsible and condition of resolution are missing (if there are none, declare it).';
$string['missing_dependencyresponsible'] = 'Every dependency needs its responsible and its condition of resolution.';
$string['missing_di'] = 'A compatible DI, assigned and enabled, is missing.';
$string['missing_expert'] = 'A compatible expert, assigned and enabled, is missing.';
$string['missing_priority'] = 'The priority with its reason is missing.';
$string['missing_purpose'] = 'The purpose is missing.';
$string['missing_requester'] = 'The requester is missing.';
$string['missing_scope'] = 'The type and initial scope of the intervention are missing.';
$string['missing_syllabus'] = 'The situation of the syllabus is missing.';
$string['missing_title'] = 'The name of the initiative is missing.';
$string['missing_unitname'] = 'The requesting unit is missing.';
$string['pluginname'] = 'CREA - Virtualisation management';
$string['privacy:acts'] = 'Acts';
$string['privacy:assignments'] = 'Assignments';
$string['privacy:commitments'] = 'Commitments';
$string['privacy:dependencies'] = 'Dependencies';
$string['privacy:enablements'] = 'Enablements';
$string['privacy:files'] = 'Files';
$string['privacy:metadata:act'] = 'Insert-only record of the formal acts performed in CREA.';
$string['privacy:metadata:act:action'] = 'The act performed.';
$string['privacy:metadata:act:informant'] = 'Who reported an external fact recorded by the act.';
$string['privacy:metadata:act:payload'] = 'Before and after values and details of the act.';
$string['privacy:metadata:act:timecreated'] = 'When the act was recorded.';
$string['privacy:metadata:act:userid'] = 'The person who performed the act.';
$string['privacy:metadata:assignment'] = 'Assignments of people to a function in a project.';
$string['privacy:metadata:assignment:assignedby'] = 'The leader who made the assignment.';
$string['privacy:metadata:assignment:combined'] = 'Whether the expert and supervisor functions are combined.';
$string['privacy:metadata:assignment:competence'] = 'The competence registered for a combined assignment.';
$string['privacy:metadata:assignment:userid'] = 'The assigned person.';
$string['privacy:metadata:commitment'] = 'Dates committed in a project.';
$string['privacy:metadata:commitment:datecurrent'] = 'The current date of the commitment.';
$string['privacy:metadata:commitment:responsibleid'] = 'The person responsible for the commitment.';
$string['privacy:metadata:commitment:usermodified'] = 'The last person who changed the commitment.';
$string['privacy:metadata:dependency'] = 'Dependencies of a project.';
$string['privacy:metadata:dependency:responsibleid'] = 'The person responsible for resolving the dependency.';
$string['privacy:metadata:dependency:responsiblename'] = 'The person responsible outside Moodle, as written.';
$string['privacy:metadata:dependency:statement'] = 'What the dependency is.';
$string['privacy:metadata:dependency:usermodified'] = 'The last person who changed the dependency.';
$string['privacy:metadata:enablement'] = 'Enablements of people by scope and function.';
$string['privacy:metadata:enablement:availability'] = 'The availability the person declared.';
$string['privacy:metadata:enablement:declaredby'] = 'Who declared the availability.';
$string['privacy:metadata:enablement:grantedby'] = 'Who granted the enablement.';
$string['privacy:metadata:enablement:recordedby'] = 'Who recorded the declared availability.';
$string['privacy:metadata:enablement:revokedby'] = 'Who revoked the enablement.';
$string['privacy:metadata:enablement:timerevoked'] = 'When the enablement was revoked.';
$string['privacy:metadata:enablement:userid'] = 'The enabled person.';
$string['privacy:metadata:file'] = 'Files stored in CREA, with purpose, author and fingerprint.';
$string['privacy:metadata:file:filename'] = 'The name of the file.';
$string['privacy:metadata:file:purpose'] = 'What the file is for.';
$string['privacy:metadata:file:status'] = 'Whether the file is a draft, cited by a formal act or withdrawn.';
$string['privacy:metadata:file:userid'] = 'The person who stored the file.';
$string['privacy:metadata:filearea'] = 'Snapshots, evidence, curricular sources and template packages.';
$string['privacy:metadata:func'] = 'The function: leader, instructional designer, expert, supervisor or Experiencia Virtual.';
$string['privacy:metadata:project'] = 'Virtualisation projects.';
$string['privacy:metadata:project:usermodified'] = 'The last person who changed the project.';
$string['privacy:metadata:reason'] = 'The reason given.';
$string['privacy:metadata:scope'] = 'Departmental scopes.';
$string['privacy:metadata:scope:usermodified'] = 'The last person who changed the scope.';
$string['privacy:metadata:timedeclared'] = 'The date declared for an external fact.';
$string['privacy:metadata:timeend'] = 'When it ends.';
$string['privacy:metadata:timemodified'] = 'When it was last changed.';
$string['privacy:metadata:timestart'] = 'When it starts.';
$string['privacy:metadata:version'] = 'Fixed versions presented for validation.';
$string['privacy:metadata:version:presentedby'] = 'The person who presented the version.';
$string['privacy:metadata:version:snapshot'] = 'The fixed content of the version.';
$string['privacy:metadata:version:timepresented'] = 'When the version was presented.';
$string['privacy:versions'] = 'Versions';
$string['rule_alreadyended'] = 'The assignment has already ended.';
$string['rule_alreadyrevoked'] = 'The enablement has already been revoked.';
$string['rule_busy'] = 'Another change to this project is being saved. Try again in a moment.';
$string['rule_cited'] = 'A file cited by a formal act cannot be withdrawn or replaced. Correct it with a new file and a reason.';
$string['rule_competencerequired'] = 'Combining expert and supervisor requires an express combined assignment with a registered competence.';
$string['rule_duplicate'] = 'It already exists and is current.';
$string['rule_filesize'] = 'The file exceeds the effective size limit for this purpose.';
$string['rule_filetype'] = 'This file type is not accepted for this purpose.';
$string['rule_historicalauthor'] = 'Whoever designed this project cannot validate or receive it, even after changing function.';
$string['rule_incompatible'] = 'These functions are incompatible in the same project.';
$string['rule_incomplete'] = 'The file is incomplete or does not match what was sent. Nothing was recorded; send it again.';
$string['rule_invalidfunc'] = 'Unknown function.';
$string['rule_missing'] = 'It cannot be saved yet. {$a}';
$string['rule_notauthor'] = 'Only the author of a draft can withdraw it.';
$string['rule_notcited'] = 'Only a cited file needs a formal correction; withdraw the draft and upload it again.';
$string['rule_notenabled'] = 'The person is not currently enabled in this scope for that function.';
$string['rule_notinitiative'] = 'Only an initiative to program can be changed or programmed this way.';
$string['rule_otherobject'] = 'The file belongs to another object or version than the act cites.';
$string['rule_reasonrequired'] = 'A reason is required.';
$string['rule_selfassign'] = 'Nobody can assign themselves.';
$string['rule_stale'] = 'The project changed since you opened it. Reload it and try again.';
$string['rule_unchanged'] = 'There are no changes since the current version.';
$string['rule_withdrawn'] = 'The file was withdrawn and cannot be cited.';
$string['settings_serviceuser'] = 'Service user';
$string['settings_serviceuser_desc'] = 'Username of the account that reads the admitted items of Syllabus. It must be active, with manual authentication (Syllabus refuses nologin accounts), and hold local/syllabus:readadmitted and local/crea:syncsyllabus in the system context.';
$string['settings_syllabus'] = 'Syllabus';
$string['settings_syllabus_desc'] = 'Items admitted in Syllabus arrive as initiatives to program in the scope that declares their unit (D1, DT-4).';
$string['syllabusinitiative'] = 'Subject {$a} (from Syllabus)';
$string['sync_failed'] = 'The synchronisation with Syllabus failed: {$a}';
$string['sync_result_busy'] = 'Another synchronisation with Syllabus is running.';
$string['sync_result_denied'] = 'Syllabus denied the service user: check local/syllabus:readadmitted and that the account is active and not nologin.';
$string['sync_result_incompatible'] = 'The installed Syllabus does not serve contract 1.3.0.';
$string['sync_result_noserviceuser'] = 'No valid service user: configure an active account with local/crea:syncsyllabus.';
$string['sync_result_ok'] = 'Syllabus: {$a->created} created, {$a->existing} already in CREA, {$a->unmatched} without a single scope.';
$string['task_sync_admissions'] = 'Synchronise admitted items from Syllabus';
