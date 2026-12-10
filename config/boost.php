<?php

return [

    // Boost writes its guidelines into CLAUDE.md once that file exists. CLAUDE.md only imports AGENTS.md.
    'agents' => [
        'claude_code' => [
            'guidelines_path' => 'AGENTS.md',
        ],
    ],

    // The project deploys with the Dockerfile, not Laravel Cloud.
    'guidelines' => [
        'exclude' => ['deployments'],
    ],

    // infer-conventions has agents write convention docs. AGENTS.md, CONTEXT.md, and LEARNINGS.md already hold them.
    'skills' => [
        'exclude' => ['infer-conventions'],
    ],

    // LEARNINGS.md and docs/adr/ hold durable lessons, so agents get no second home for them in .ai/rules.
    'rules' => [
        'enabled' => false,
    ],

];
