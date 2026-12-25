<?php

namespace App\Lab\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * SECURITY LAB – Help Center.
 *  SCL-INJ-04: the search topic is reflected unescaped (view lab/help/index).
 *  SCL-INJ-05: resources/js/lab/help.js writes location.hash into the DOM.
 *  SCL-DEP-01: the page loads the outdated jquery-legacy (3.4.1) package.
 */
class HelpCenterController extends Controller
{
    public const ARTICLES = [
        ['id' => 'getting-started', 'category' => 'Getting started', 'title' => 'Getting started with SecureCRM',
            'body' => 'SecureCRM organises your work around clients, leads, opportunities and tasks. Use the sidebar to move between modules and the search bar to find any record quickly. Your dashboard summarises the records you are responsible for.'],
        ['id' => 'clients', 'category' => 'Clients', 'title' => 'Managing clients and contacts',
            'body' => 'Open a client to see company details, contacts, opportunities, tickets, tasks and documents in one place. Add internal notes to keep your team informed; notes appear on the client activity timeline.'],
        ['id' => 'leads', 'category' => 'Leads', 'title' => 'Qualifying and converting leads',
            'body' => 'Leads move from New to Contacted to Qualified. Once a lead is qualified you can convert it into a client, which creates the client, a primary contact and optionally an opportunity.'],
        ['id' => 'opportunities', 'category' => 'Sales', 'title' => 'Working with opportunities and approvals',
            'body' => 'Track deal value, expected close date and stage. Discounts above 15% require manager approval before a deal can be marked Closed Won. Request approval from the opportunity page.'],
        ['id' => 'tasks', 'category' => 'Productivity', 'title' => 'Tasks, reminders and notifications',
            'body' => 'Create tasks against clients, leads or opportunities and assign them to colleagues. You receive in-app notifications for new assignments and reminders for tasks due within 24 hours.'],
        ['id' => 'documents', 'category' => 'Documents', 'title' => 'Uploading and sharing documents',
            'body' => 'Upload PDFs, Office documents, CSV and images up to 5 MB. Choose who can see a document: only you, your team, or your whole organization.'],
        ['id' => 'reports', 'category' => 'Reports', 'title' => 'Running and exporting reports',
            'body' => 'Reports cover clients, leads, sales and user activity. Filter by date range and export to CSV for further analysis.'],
        ['id' => 'security', 'category' => 'Account', 'title' => 'Keeping your account secure',
            'body' => 'Use a strong, unique password and sign out on shared computers. Administrators can review login history in Audit Logs.'],
        ['id' => 'api', 'category' => 'Developers', 'title' => 'Using the SecureCRM API',
            'body' => 'Create an API token and call the REST API at /api/v1. Interactive documentation is available from the Developers section of the sidebar.'],
    ];

    public function index(Request $request)
    {
        $topic = $request->query('topic');
        $articles = collect(self::ARTICLES);

        if (filled($topic)) {
            $needle = Str::lower($topic);
            $articles = $articles->filter(fn ($a) => Str::contains(Str::lower($a['title'].' '.$a['body'].' '.$a['category']), $needle));
        }

        return view('lab.help.index', [
            'topic' => $topic,
            'articles' => $articles->values(),
            'categories' => collect(self::ARTICLES)->pluck('category')->unique()->values(),
        ]);
    }

    public function articles()
    {
        return response()->json(['data' => collect(self::ARTICLES)->map(fn ($a) => ['id' => $a['id'], 'title' => $a['title'], 'category' => $a['category']])]);
    }
}
