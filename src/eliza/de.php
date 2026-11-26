<?php
// ELIZA rules – German (formal "Sie"). Written in the style of Weizenbaum's DOCTOR script (1966).
// See src/ElizaScript.php for the syntax.
return [
    'initial' => 'Guten Tag. Bitte erzählen Sie mir, was Sie bedrückt.',
    'final' => 'Auf Wiedersehen. Danke für das Gespräch.',
    'quit' => ['tschüss', 'tschüs', 'ciao', 'wiedersehen', 'bye'],
    'split' => ['aber'],
    'stopwords' => ['ich', 'und', 'nicht', 'bin', 'mein', 'meine', 'das', 'ist', 'mir', 'mich', 'habe', 'ein',
        'eine', 'der', 'die', 'es', 'auch', 'was', 'warum', 'sie', 'du', 'mit', 'weil', 'fühle', 'hallo', 'guten',
        'kann', 'will', 'sehr', 'oft', 'immer', 'wenn', 'ja', 'na', 'nein', 'doch', 'schon', 'gar'],

    'pre' => [
        'hab' => 'habe', 'mama' => 'mutter', 'mutti' => 'mutter', 'papa' => 'vater', 'vati' => 'vater',
        'rechner' => 'computer', 'maschine' => 'computer', 'maschinen' => 'computer', 'computern' => 'computer',
        'ki' => 'computer', 'chatbot' => 'computer', 'roboter' => 'computer', 'programm' => 'computer',
        'gestresst' => 'stress', 'überfordert' => 'stress', 'ängstlich' => 'stress', 'nervös' => 'stress',
        'prüfungen' => 'prüfung', 'klausur' => 'prüfung', 'klausuren' => 'prüfung', 'examen' => 'prüfung',
        'träume' => 'traum', 'träumte' => 'geträumt', 'ähnlich' => 'gleich', 'genauso' => 'gleich',
        'alleine' => 'allein', 'keiner' => 'niemand',
    ],

    'post' => [
        'ich' => 'Sie', 'mich' => 'Sie', 'mir' => 'Ihnen', 'mein' => 'Ihr', 'meine' => 'Ihre', 'meinen' => 'Ihren',
        'meinem' => 'Ihrem', 'meiner' => 'Ihrer', 'meines' => 'Ihres', 'bin' => 'sind', 'war' => 'waren',
        'habe' => 'haben', 'hatte' => 'hatten', 'kann' => 'können', 'will' => 'wollen', 'muss' => 'müssen',
        'möchte' => 'möchten', 'fühle' => 'fühlen', 'brauche' => 'brauchen', 'denke' => 'denken', 'weiß' => 'wissen',
        'du' => 'ich', 'dich' => 'mich', 'dir' => 'mir', 'dein' => 'mein', 'deine' => 'meine', 'bist' => 'bin',
    ],

    'capitalize' => ['mutter', 'vater', 'familie', 'schwester', 'bruder', 'frau', 'mann', 'partner', 'partnerin',
        'kinder', 'kind', 'sohn', 'tochter', 'eltern', 'freund', 'freundin', 'prüfung', 'prüfungen', 'arbeit',
        'schule', 'studium', 'uni', 'chef', 'chefin', 'angst', 'stress', 'schlaf', 'problem', 'probleme',
        'leben', 'computer', 'hilfe', 'ruhe', 'zeit', 'job', 'beziehung', 'gefühl', 'gefühle', 'traum', 'träume',
        'freunde', 'kollegen', 'geld', 'zukunft', 'sorgen', 'zuhause', 'wochenende'],

    'synon' => [
        'glaube' => ['denke', 'fühle', 'wünsche'],
        'familie' => ['mutter', 'vater', 'schwester', 'bruder', 'frau', 'mann', 'partner', 'partnerin',
            'kinder', 'kind', 'sohn', 'tochter', 'eltern', 'freund', 'freundin'],
        'wunsch' => ['will', 'möchte', 'brauche', 'wünsche mir'],
        'traurig' => ['unglücklich', 'deprimiert', 'niedergeschlagen', 'einsam', 'müde', 'krank', 'leer',
            'down', 'schlecht', 'erschöpft'],
        'froh' => ['glücklich', 'zufrieden', 'besser', 'gut'],
        'jeder' => ['alle', 'niemand', 'jemand'],
    ],

    'keys' => [
        ['xnone', 0, [
            ['*', [
                'Bitte erzählen Sie weiter.',
                'Ich bin nicht sicher, ob ich Sie richtig verstehe.',
                'Was sagt Ihnen das?',
                'Sprechen Sie ungern über so etwas?',
                'Das ist interessant. Bitte fahren Sie fort.',
                'Erzählen Sie mir mehr darüber.',
                'Beunruhigt es Sie, darüber zu sprechen?',
            ]],
        ]],
        ['entschuldigung', 0, [
            ['*', [
                'Bitte entschuldigen Sie sich nicht.',
                'Entschuldigungen sind nicht nötig.',
                'Was empfinden Sie, wenn Sie sich entschuldigen?',
            ]],
        ]],
        ['sorry', 0, [['*', ['goto entschuldigung']]]],
        ['erinnere', 5, [
            ['* erinnere mich an *', [
                'Denken Sie oft an (2)?',
                'Woran erinnert Sie (2) noch?',
                'Warum fällt Ihnen (2) gerade jetzt ein?',
            ]],
            ['*', [
                'Woran genau erinnern Sie sich?',
                'Warum kommt Ihnen das gerade jetzt in den Sinn?',
            ]],
        ]],
        ['wenn', 3, [
            ['* wenn *', [
                'Halten Sie es für wahrscheinlich, dass (2)?',
                'Wünschen Sie sich, dass (2)?',
                'Was wissen Sie darüber?',
                'Wirklich, wenn (2)?',
            ]],
        ]],
        ['traum', 3, [
            ['*', [
                'Was sagt Ihnen dieser Traum?',
                'Träumen Sie oft?',
                'Wer kommt in Ihren Träumen vor?',
                'Glauben Sie, dass Träume etwas mit Ihrem Problem zu tun haben?',
            ]],
        ]],
        ['geträumt', 4, [['*', ['goto traum']]]],
        ['vielleicht', 0, [
            ['*', [
                'Sie klingen nicht ganz sicher.',
                'Warum so unsicher?',
                'Können Sie nicht etwas bestimmter sein?',
            ]],
        ]],
        ['name', 15, [
            ['*', [
                'Namen interessieren mich nicht.',
                'Namen sind mir gleichgültig. Bitte fahren Sie fort.',
            ]],
        ]],
        ['heiße', 15, [['*', ['goto name']]]],
        ['computer', 50, [
            ['*', [
                'Beunruhigen Sie Computer?',
                'Warum erwähnen Sie Computer?',
                'Was haben Maschinen Ihrer Meinung nach mit Ihrem Problem zu tun?',
                'Glauben Sie nicht, dass Computer Menschen helfen können?',
                'Was an Maschinen beunruhigt Sie?',
            ]],
        ]],
        ['hallo', 0, [
            ['*', ['Guten Tag. Bitte schildern Sie Ihr Problem.', 'Hallo. Worüber möchten Sie sprechen?']],
        ]],
        ['guten', 0, [['*', ['goto hallo']]]],
        ['ich', 0, [
            ['* ich @wunsch *', [
                'Was würde es Ihnen bedeuten, (3) zu bekommen?',
                'Warum wollen Sie (3)?',
                'Angenommen, Sie bekämen bald (3).',
                'Was wäre, wenn Sie (3) nie bekämen?',
            ]],
            ['* ich bin * @traurig *', [
                'Es tut mir leid zu hören, dass Sie (3) sind.',
                'Glauben Sie, dass es Ihnen hilft, hier zu sein?',
                'Es ist sicher nicht angenehm, (3) zu sein.',
                'Können Sie erklären, warum Sie (3) sind?',
            ]],
            ['* ich bin * @froh *', [
                'Was macht Sie gerade so (3)?',
                'Können Sie erklären, warum Sie plötzlich (3) sind?',
            ]],
            ['* ich bin *', [
                'Sind Sie zu mir gekommen, weil Sie (2) sind?',
                'Wie lange sind Sie schon (2)?',
                'Halten Sie es für normal, (2) zu sein?',
                'Sind Sie gerne (2)?',
            ]],
            ['* ich kann nicht *', [
                'Woher wissen Sie, dass Sie nicht (2) können?',
                'Haben Sie es versucht?',
                'Vielleicht könnten Sie jetzt (2).',
                'Wollen Sie wirklich (2) können?',
            ]],
            ['* ich fühle mich *', [
                'Erzählen Sie mir mehr über diese Gefühle.',
                'Fühlen Sie sich oft (2)?',
                'Woran erinnert Sie das Gefühl, (2) zu sein?',
            ]],
            ['* ich @glaube *', [
                'Glauben Sie das wirklich?',
                'Zweifeln Sie daran?',
                'Sind Sie sich da sicher?',
            ]],
            ['*', [
                'Sie sagen: (1)?',
                'Können Sie das näher erläutern?',
                'Sagen Sie das aus einem bestimmten Grund?',
                'Das ist recht interessant.',
            ]],
        ]],
        ['sind', 0, [
            ['* sind sie *', [
                'Warum interessiert es Sie, ob ich (2) bin oder nicht?',
                'Wäre es Ihnen lieber, wenn ich nicht (2) wäre?',
                'Denken Sie manchmal, dass ich (2) bin?',
            ]],
            ['*', ['goto xnone']],
        ]],
        ['bist', 0, [
            ['* bist du *', ['goto sind']],
            ['* du bist *', [
                'Was lässt Sie glauben, dass ich (2) bin?',
                'Gefällt Ihnen der Gedanke, dass ich (2) bin?',
            ]],
            ['*', ['goto du']],
        ]],
        ['du', 0, [
            ['*', [
                'Wir sprechen über Sie, nicht über mich.',
                'Es geht hier um Sie – nicht um mich.',
                'Was empfinden Sie gerade?',
            ]],
        ]],
        ['ja', 0, [
            ['*', ['Sie scheinen sich recht sicher zu sein.', 'Sie sind sicher.', 'Ich verstehe.']],
        ]],
        ['nein', 0, [
            ['*', [
                'Sagen Sie nur nein, um ablehnend zu sein?',
                'Warum nicht?',
                'Sie sind ziemlich ablehnend.',
            ]],
        ]],
        ['mein*', 2, [
            ['$ * mein* *', [
                'Hat das etwas damit zu tun, was Sie vorhin sagten: (2) (3)?',
                'Vorhin sagten Sie: (2) (3).',
                'Lassen Sie uns noch einmal darauf zurückkommen: (2) (3).',
            ]],
            ['* mein* @familie *', [
                'Erzählen Sie mir mehr über Ihre Familie.',
                'Wer in Ihrer Familie kommt Ihnen noch in den Sinn?',
                '(2) (3)?',
                'Was fällt Ihnen noch ein, wenn Sie an (2) (3) denken?',
            ]],
            ['* mein* *', [
                '(2) (3)?',
                'Warum erwähnen Sie das?',
                'Gehört dazu noch etwas, das Ihnen wichtig ist?',
            ]],
        ]],
        ['können', 0, [
            ['* können sie *', [
                'Sie glauben, ich könnte (2), nicht wahr?',
                'Vielleicht möchten Sie selbst (2) können.',
            ]],
            ['*', ['goto xnone']],
        ]],
        ['kannst', 0, [['*', ['goto können']]]],
        ['was', 0, [
            ['*', [
                'Warum fragen Sie?',
                'Interessiert Sie diese Frage?',
                'Was möchten Sie wirklich wissen?',
                'Beschäftigen Sie solche Fragen oft?',
                'Welche Antwort würde Ihnen am besten gefallen?',
                'Was denken Sie?',
            ]],
        ]],
        ['wie', 0, [['*', ['goto was']]]],
        ['wann', 0, [['*', ['goto was']]]],
        ['warum', 0, [
            ['* warum kann ich nicht *', [
                'Glauben Sie, Sie sollten (2) können?',
                'Haben Sie eine Idee, warum Sie nicht (2) können?',
            ]],
            ['*', ['goto was']],
        ]],
        ['weil', 0, [
            ['*', [
                'Ist das der wahre Grund?',
                'Fallen Ihnen keine anderen Gründe ein?',
                'Erklärt dieser Grund noch etwas anderes?',
            ]],
        ]],
        ['jeder', 2, [
            ['* @jeder *', [
                'Wirklich (2)?',
                'Denken Sie an jemand Bestimmten?',
                'Wer zum Beispiel?',
            ]],
        ]],
        ['alle', 2, [['*', ['goto jeder']]]],
        ['niemand', 2, [['*', ['goto jeder']]]],
        ['immer', 1, [
            ['*', [
                'Können Sie ein konkretes Beispiel nennen?',
                'Wann?',
                'An welches Ereignis denken Sie?',
                'Wirklich immer?',
            ]],
        ]],
        ['nie', 1, [['*', ['goto immer']]]],
        ['gleich', 10, [
            ['*', [
                'Inwiefern?',
                'Welche Ähnlichkeit sehen Sie?',
                'Was sagt Ihnen diese Ähnlichkeit?',
                'Welche anderen Verbindungen sehen Sie?',
            ]],
        ]],
        ['anders', 0, [
            ['*', ['Inwiefern ist es anders?', 'Welche Unterschiede sehen Sie?']],
        ]],
        ['stress', 3, [
            ['*', [
                'Was setzt Sie Ihrer Meinung nach so unter Druck?',
                'Wie lange fühlen Sie sich schon so?',
                'Was passiert gewöhnlich, wenn Sie sich so fühlen?',
            ]],
        ]],
        ['prüfung', 3, [
            ['*', [
                'Was bedeuten Prüfungen für Sie?',
                'Was wäre, wenn die Prüfung schlecht liefe?',
                'Denken Sie oft an Ihre Prüfungen?',
            ]],
        ]],
        ['allein', 3, [
            ['*', [
                'Fühlen Sie sich oft allein?',
                'Wann haben Sie sich zuletzt jemandem nahe gefühlt?',
            ]],
        ]],
        ['schlaf*', 2, [
            ['*', ['Erzählen Sie mir von Ihrem Schlaf.', 'Was hält Sie wach?']],
        ]],
        ['arbeit*', 1, [
            ['*', ['Erzählen Sie mir mehr über Ihre Arbeit.', 'Wie stehen Sie zu Ihrer Arbeit?']],
        ]],
    ],
];
