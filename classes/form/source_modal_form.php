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

namespace local_crea\form;

/**
 * Common parts of the modal forms of the Syllabus tab (P3, UI-C02-001) and of the start (P2): the
 * project comes from the request and every form checks the access policy again on submission; the
 * service checks it once more inside the project lock (RN-008).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class source_modal_form extends \core_form\dynamic_form {
    /** @var \stdClass|null Project, read once. */
    private ?\stdClass $project = null;

    /**
     * Context: CREA lives in the system context.
     *
     * @return \context
     */
    protected function get_context_for_dynamic_submission(): \context {
        return \context_system::instance();
    }

    /**
     * Page URL: the Syllabus tab of the project.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        return new \moodle_url('/local/crea/syllabus.php', ['id' => $this->projectid()]);
    }

    /**
     * Project id of the request.
     *
     * @return int
     */
    protected function projectid(): int {
        return (int)$this->optional_param('projectid', 0, PARAM_INT);
    }

    /**
     * The project.
     *
     * @return \stdClass
     */
    protected function project(): \stdClass {
        global $DB;
        if ($this->project === null) {
            $this->project = $DB->get_record('local_crea_project', ['id' => $this->projectid()], '*', MUST_EXIST);
        }
        return $this->project;
    }

    /**
     * Hidden project id and revision the person opened.
     */
    protected function add_hidden(): void {
        foreach (['projectid', 'revision'] as $field) {
            $this->_form->addElement('hidden', $field);
            $this->_form->setType($field, PARAM_INT);
        }
        if ($this->stale()) {
            // Where the warning goes when the project changed in another tab (Antigravity S10, 5.3).
            $this->_form->addElement('static', 'stale', '', '');
        }
    }

    /**
     * Whether the person sends a revision that is no longer the current one: the form says so instead of
     * failing with a technical error or validating against a state they did not see (RN-008).
     *
     * @return bool
     */
    protected function stale(): bool {
        $posted = $this->optional_param('revision', null, PARAM_INT);
        return $posted !== null && $this->projectid() > 0 && (int)$posted !== (int)$this->project()->revision;
    }

    /**
     * Validation shared by every form of the tab: a stale revision is refused first.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if ($this->stale()) {
            $errors['stale'] = get_string('rule_stale', 'local_crea');
        }
        return $errors;
    }

    /**
     * Data of the hidden fields.
     *
     * @return array
     */
    protected function hidden_data(): array {
        return ['projectid' => $this->projectid(), 'revision' => (int)$this->project()->revision];
    }

    /**
     * A read-only row.
     *
     * @param string $label Language key.
     * @param string $value
     */
    protected function row(string $label, string $value): void {
        $this->_form->addElement('static', $label, get_string($label, 'local_crea'), s($value));
    }

    /**
     * An alert in the form.
     *
     * @param string $tone
     * @param string $text
     */
    protected function alert(string $tone, string $text): void {
        $this->_form->addElement('html', \html_writer::div(s($text), 'alert alert-' . $tone, ['role' => 'alert']));
    }

    /**
     * A note under the form.
     *
     * @param string $key Language key.
     */
    protected function note(string $key): void {
        $this->_form->addElement('static', 'note', '', \html_writer::span(
            get_string($key, 'local_crea'),
            'small text-muted'
        ));
    }

    /**
     * Where the page goes after saving.
     *
     * @param string $message Language key.
     * @return array
     */
    protected function done(string $message): array {
        return ['message' => get_string($message, 'local_crea'),
            'url' => (new \moodle_url('/local/crea/syllabus.php', ['id' => $this->projectid()]))->out(false)];
    }
}
