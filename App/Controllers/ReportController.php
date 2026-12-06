<?php

namespace App\Controllers;

use App\Models\Report;
use App\Models\User;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class ReportController
 * Handles actions related to weather reports.
 *
 * @package App\Controllers
 */
class ReportController extends BaseController
{
    /**
     * Reports can be managed only by logged in users. Ownership is checked in the individual actions.
     */
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn();
    }

    /**
     * Lists the user's own reports, administrators see all of them (Read).
     */
    public function index(Request $request): Response
    {
        $users = [];
        foreach (User::getAll() as $u) {
            $users[$u->id] = $u;
        }
        $reports = $this->user->isAdmin()
            ? Report::getAll(orderBy: 'id DESC')
            : Report::getAll('user_id = ?', [$this->user->getId()], 'id DESC');
        return $this->html(['reports' => $reports, 'users' => $users]);
    }

    /**
     * Shows the form for a new report and stores it on POST (Create).
     */
    public function create(Request $request): Response
    {
        $report = new Report();
        $report->userId = $this->user->getId();
        if ($request->isPost()) {
            $this->fillFromRequest($report, $request);
            $report->save();
            return $this->redirect($this->url('report.index'));
        }
        return $this->html([
            'report' => $report,
            'users' => User::getAll(orderBy: 'username'),
            'title' => 'Nový report',
            'action' => $this->url('report.create'),
        ], 'form');
    }

    /**
     * Shows the form for an existing report and saves changes on POST (Update).
     *
     * @throws HttpException If the report does not exist or belongs to another user.
     */
    public function edit(Request $request): Response
    {
        $id = $request->value('id');
        $report = $this->findOwnReport($id);
        if ($request->isPost()) {
            $this->fillFromRequest($report, $request);
            $report->save();
            return $this->redirect($this->url('report.index'));
        }
        return $this->html([
            'report' => $report,
            'users' => User::getAll(orderBy: 'username'),
            'title' => 'Upraviť report',
            'action' => $this->url('report.edit', ['id' => $id]),
        ], 'form');
    }

    /**
     * Deletes a report (Delete). Only accepts POST.
     *
     * @throws HttpException If the report does not exist or belongs to another user.
     */
    public function delete(Request $request): Response
    {
        if ($request->isPost()) {
            $this->findOwnReport($request->post('id'))->delete();
        }
        return $this->redirect($this->url('report.index'));
    }

    /**
     * Displays the report editor page.
     *
     * @return Response The response object containing the rendered HTML for the editor page.
     * @throws HttpException If the report does not exist or belongs to another user.
     */
    public function editor(Request $request): Response
    {
        return $this->html(['report' => $this->findOwnReport($request->value('id'))]);
    }

    /**
     * Returns the report if the current user may manage it.
     *
     * @throws HttpException 404 if the report does not exist, 403 if it belongs to another user.
     */
    private function findOwnReport(mixed $id): Report
    {
        $report = Report::getOne($id);
        if ($report === null) {
            throw new HttpException(404, 'Report neexistuje.');
        }
        if (!$this->user->isAdmin() && $report->userId !== $this->user->getId()) {
            throw new HttpException(403);
        }
        return $report;
    }

    /**
     * Copies only the editable fields. Model::setFromRequest() is not used, because it would let the user overwrite
     * the id or the owner. Only an administrator may choose the owner (1:N User -> Report).
     */
    private function fillFromRequest(Report $report, Request $request): void
    {
        $report->name = $request->post('name');
        $report->width = (int)$request->post('width');
        $report->height = (int)$request->post('height');
        $report->visibility = $request->post('visibility') === 'public' ? 'public' : 'private';

        if ($this->user->isAdmin()) {
            $owner = $request->post('owner_id');
            $report->userId = ($owner === null || $owner === '') ? null : (int)$owner;
        } else {
            $report->userId = $this->user->getId();
        }
    }
}
