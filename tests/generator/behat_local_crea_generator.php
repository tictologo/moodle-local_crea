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
 * Behat data generator for local_crea: fictitious scopes, enablements, projects, assignments,
 * commitments, dependencies, decisions and template versions (rule 6 of CLAUDE.md). Scopes go by idnumber, projects by code.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_crea_generator extends behat_generator_base {
    /**
     * Entities that scenarios can create.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'scopes' => [
                'singular' => 'scope',
                'datagenerator' => 'scope',
                'required' => ['idnumber', 'name'],
            ],
            'enablements' => [
                'singular' => 'enablement',
                'datagenerator' => 'enablement',
                'required' => ['user', 'scope', 'func'],
                'switchids' => ['user' => 'userid', 'scope' => 'scopeid'],
            ],
            'projects' => [
                'singular' => 'project',
                'datagenerator' => 'project',
                'required' => ['scope', 'code', 'title'],
                'switchids' => ['scope' => 'scopeid'],
            ],
            'assignments' => [
                'singular' => 'assignment',
                'datagenerator' => 'assignment',
                'required' => ['user', 'project', 'func'],
                'switchids' => ['user' => 'userid', 'project' => 'projectid'],
            ],
            'commitments' => [
                'singular' => 'commitment',
                'datagenerator' => 'commitment',
                'required' => ['project', 'kind', 'datecurrent'],
                'switchids' => ['project' => 'projectid'],
            ],
            'dependencies' => [
                'singular' => 'dependency',
                'datagenerator' => 'dependency',
                'required' => ['project', 'statement'],
                'switchids' => ['project' => 'projectid'],
            ],
            'decisions' => [
                'singular' => 'decision',
                'datagenerator' => 'decision',
                'required' => ['project', 'kind', 'proposer', 'reason'],
                'switchids' => ['project' => 'projectid', 'proposer' => 'proposerid'],
            ],
            'templates' => [
                'singular' => 'template',
                'datagenerator' => 'template',
                'required' => ['family', 'version'],
            ],
            'modules' => [
                'singular' => 'module',
                'datagenerator' => 'module',
                'required' => ['project', 'title'],
                'switchids' => ['project' => 'projectid'],
            ],
            'transversals' => [
                'singular' => 'transversal',
                'datagenerator' => 'transversal',
                'required' => ['project', 'statement'],
                'switchids' => ['project' => 'projectid'],
            ],
            'lessons' => [
                'singular' => 'lesson',
                'datagenerator' => 'activity',
                'required' => ['module', 'title'],
                'switchids' => ['module' => 'moduleid'],
            ],
            'activities' => [
                'singular' => 'activity',
                'datagenerator' => 'activity',
                'required' => ['module', 'moment', 'title'],
                'switchids' => ['module' => 'moduleid'],
            ],
            'presentations' => [
                'singular' => 'presentation',
                'datagenerator' => 'presentation',
                'required' => ['project'],
                'switchids' => ['project' => 'projectid'],
            ],
            'needs' => [
                'singular' => 'need',
                'datagenerator' => 'need',
                'required' => ['project', 'title'],
                'switchids' => ['project' => 'projectid'],
            ],
            'pages' => [
                'singular' => 'page',
                'datagenerator' => 'page',
                'required' => ['lesson', 'title'],
                'switchids' => ['lesson' => 'activityid'],
            ],
            'objectives' => [
                'singular' => 'objective',
                'datagenerator' => 'objective',
                'required' => ['project', 'statement'],
                'switchids' => ['project' => 'projectid'],
            ],
            'structure requests' => [
                'singular' => 'structure request',
                'datagenerator' => 'structure_request',
                'required' => ['project'],
                'switchids' => ['project' => 'projectid'],
            ],
            'observations' => [
                'singular' => 'observation',
                'datagenerator' => 'observation',
                'required' => ['module', 'author', 'category', 'statement'],
                'switchids' => ['module' => 'moduleid', 'author' => 'authorid'],
            ],
            'pending items' => [
                'singular' => 'pending item',
                'datagenerator' => 'pending',
                'required' => ['project', 'responsible', 'action', 'object'],
                'switchids' => ['project' => 'projectid', 'responsible' => 'responsibleid'],
            ],
        ];
    }

    /**
     * Scope id by idnumber.
     *
     * @param string $idnumber
     * @return int
     */
    protected function get_scope_id(string $idnumber): int {
        global $DB;
        return (int)$DB->get_field('local_crea_scope', 'id', ['idnumber' => $idnumber], MUST_EXIST);
    }

    /**
     * Project id by code.
     *
     * @param string $code
     * @return int
     */
    protected function get_project_id(string $code): int {
        global $DB;
        return (int)$DB->get_field('local_crea_project', 'id', ['code' => $code], MUST_EXIST);
    }

    /**
     * Module id by its title (titles of the fictitious data are unique).
     *
     * @param string $title
     * @return int
     */
    protected function get_module_id(string $title): int {
        global $DB;
        return (int)$DB->get_field('local_crea_module', 'id', ['title' => $title], MUST_EXIST);
    }

    /**
     * Lesson id by its title.
     *
     * @param string $title
     * @return int
     */
    protected function get_lesson_id(string $title): int {
        global $DB;
        return (int)$DB->get_field('local_crea_activity', 'id', ['title' => $title], MUST_EXIST);
    }

    /**
     * Proposer id by username.
     *
     * @param string $username
     * @return int
     */
    protected function get_proposer_id(string $username): int {
        return $this->get_user_id($username);
    }

    /**
     * Responsible id by username.
     *
     * @param string $username
     * @return int
     */
    protected function get_responsible_id(string $username): int {
        return $this->get_user_id($username);
    }

    /**
     * Author id by username.
     *
     * @param string $username
     * @return int
     */
    protected function get_author_id(string $username): int {
        return $this->get_user_id($username);
    }
}
