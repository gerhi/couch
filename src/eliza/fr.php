<?php
// ELIZA rules – French (formal "vous"). Written in the style of Weizenbaum's DOCTOR script (1966).
// See src/ElizaScript.php for the syntax.
return [
    'initial' => 'Bonjour. Dites-moi ce qui vous préoccupe.',
    'final' => 'Au revoir. Merci pour cette conversation.',
    'quit' => ['revoir', 'adieu', 'bye'],
    'split' => ['mais'],
    'stopwords' => ['je', 'et', 'le', 'la', 'les', 'pas', 'suis', 'mon', 'ma', 'mes', 'est', 'vous', 'ne', 'de',
        'une', 'un', 'moi', 'pourquoi', 'que', 'tu', 'très', 'avec', 'pour', 'bonjour', 'salut', 'parce', 'toujours',
        'du', 'des', 'oui', 'non', 'mais', 'sens', 'veux'],

    // Split elisions so that "j'ai" becomes "je ai" for matching (put back together by 'tidy').
    'pre_regex' => [
        "~\\b(j|m|t|l|d|n|s|c)'~u" => '$1e ',
        "~\\bqu'~u" => 'que ',
    ],

    'pre' => [
        'maman' => 'mère', 'papa' => 'père', 'machine' => 'ordinateur', 'machines' => 'ordinateur',
        'ordinateurs' => 'ordinateur', 'robot' => 'ordinateur', 'ia' => 'ordinateur', 'chatbot' => 'ordinateur',
        'programme' => 'ordinateur', 'stressé' => 'stress', 'stressée' => 'stress', 'angoissé' => 'stress',
        'angoissée' => 'stress', 'anxieux' => 'stress', 'anxieuse' => 'stress', 'examens' => 'examen',
        'partiels' => 'examen', 'partiel' => 'examen', 'rêves' => 'rêve', 'pareil' => 'semblable',
        'pareille' => 'semblable', 'identique' => 'semblable', 'salut' => 'bonjour', 'désolé' => 'pardon',
        'désolée' => 'pardon', 'excusez-moi' => 'pardon',
    ],

    'post' => [
        'je' => 'vous', 'me' => 'vous', 'moi' => 'vous', 'mon' => 'votre', 'ma' => 'votre', 'mes' => 'vos',
        'suis' => 'êtes', 'ai' => 'avez', 'étais' => 'étiez', 'avais' => 'aviez', 'peux' => 'pouvez',
        'pouvais' => 'pouviez', 'veux' => 'voulez', 'voudrais' => 'voudriez', 'sens' => 'sentez',
        'pense' => 'pensez', 'dois' => 'devez', 'fais' => 'faites', 'vais' => 'allez', 'sais' => 'savez',
        'aime' => 'aimez', 'dors' => 'dormez', 'moi-même' => 'vous-même',
        'vous' => 'je', 'votre' => 'mon', 'vos' => 'mes', 'êtes' => 'suis',
        'tu' => 'je', 'te' => 'me', 'toi' => 'moi', 'ton' => 'mon', 'ta' => 'ma', 'tes' => 'mes', 'es' => 'suis',
    ],

    // Put elisions back: "je ai" -> "j'ai", "que il" -> "qu'il".
    'tidy' => [
        '~\b(j|m|t|l|d|n|s|c)e ([aeiouyhéèêàâîô])~iu' => "$1'$2",
        '~\bque ([aeiouyéèêàâîô])~iu' => "qu'$1",
    ],

    'synon' => [
        'croire' => ['pense', 'crois', 'sens', 'souhaite'],
        'famille' => ['mère', 'père', 'sœur', 'soeur', 'frère', 'femme', 'mari', 'enfants', 'enfant', 'fils',
            'fille', 'parents', 'copain', 'copine', 'partenaire', 'ami', 'amie'],
        'desir' => ['veux', 'voudrais', 'souhaite', 'ai besoin de'],
        'triste' => ['malheureux', 'malheureuse', 'déprimé', 'déprimée', 'seul', 'seule', 'fatigué',
            'fatiguée', 'mal', 'vide', 'épuisé', 'épuisée'],
        'heureux' => ['heureuse', 'content', 'contente', 'mieux', 'bien'],
        'tous' => ['tout le monde', 'personne', 'chacun'],
        'mon' => ['ma', 'mes'],
    ],

    'keys' => [
        ['xnone', 0, [
            ['*', [
                'Continuez, je vous prie.',
                'Je ne suis pas sûr de bien vous comprendre.',
                "Qu'est-ce que cela vous suggère?",
                'Est-ce difficile pour vous de parler de ces choses?',
                "C'est intéressant. Continuez.",
                "Dites-m'en davantage.",
                'Cela vous gêne-t-il d\'en parler?',
            ]],
        ]],
        ['pardon', 0, [
            ['*', [
                'Ne vous excusez pas.',
                'Les excuses ne sont pas nécessaires.',
                'Que ressentez-vous quand vous vous excusez?',
            ]],
        ]],
        ['souviens', 5, [
            ['* je me souviens de *', [
                'Pensez-vous souvent à cela?',
                'Pourquoi vous souvenez-vous de (2) maintenant?',
                'Quel lien voyez-vous entre moi et cela?',
            ]],
            ['*', ['Pourquoi cela vous revient-il maintenant?', 'Pensez-vous souvent à cela?']],
        ]],
        ['si', 3, [
            ['* si *', [
                'Que se passerait-il si (2)?',
                'Le souhaitez-vous vraiment?',
                'Que savez-vous de cela?',
                'Vraiment, si (2)?',
            ]],
        ]],
        ['rêve', 3, [
            ['*', [
                'Que vous suggère ce rêve?',
                'Rêvez-vous souvent?',
                'Qui apparaît dans vos rêves?',
                'Pensez-vous que les rêves ont un rapport avec votre problème?',
            ]],
        ]],
        ['rêvé', 4, [['*', ['goto rêve']]]],
        ['peut-être', 0, [
            ['*', [
                'Vous ne semblez pas très sûr.',
                'Pourquoi ce ton hésitant?',
                'Ne pouvez-vous pas être plus affirmatif?',
            ]],
        ]],
        ['nom', 15, [
            ['*', [
                "Les noms ne m'intéressent pas.",
                "Les noms m'importent peu. Continuez, je vous prie.",
            ]],
        ]],
        ['appelle', 15, [['*', ['goto nom']]]],
        ['ordinateur', 50, [
            ['*', [
                'Les ordinateurs vous inquiètent-ils?',
                'Pourquoi parlez-vous des ordinateurs?',
                'Quel rapport les machines ont-elles avec votre problème, selon vous?',
                'Ne pensez-vous pas que les machines peuvent aider les gens?',
            ]],
        ]],
        ['bonjour', 0, [
            ['*', ['Bonjour. Quel est votre problème?', 'Bonjour. De quoi aimeriez-vous parler?']],
        ]],
        ['je', 0, [
            ['* je @desir *', [
                'Que cela signifierait-il pour vous de l\'obtenir?',
                'Pourquoi en avez-vous envie?',
                'Supposons que vous l\'obteniez bientôt.',
                "Et si cela n'arrivait jamais?",
            ]],
            ['* je suis * @triste *', [
                "Je suis désolé d'apprendre que vous êtes (3).",
                'Pensez-vous que venir ici vous aidera?',
                "Ce n'est sûrement pas agréable d'être (3).",
                'Pouvez-vous expliquer ce qui vous rend (3)?',
            ]],
            ['* je suis * @heureux *', [
                "Qu'est-ce qui vous rend (3) en ce moment?",
                "Pouvez-vous expliquer pourquoi vous êtes soudain (3)?",
            ]],
            ['* je suis *', [
                'Est-ce parce que vous êtes (2) que vous êtes venu me voir?',
                'Depuis combien de temps êtes-vous (2)?',
                "Pensez-vous qu'il est normal d'être (2)?",
                'Aimez-vous être (2)?',
            ]],
            ['* je ne peux pas *', [
                'Comment savez-vous que vous ne pouvez pas (2)?',
                'Avez-vous essayé?',
                'Peut-être pourriez-vous (2) maintenant.',
                'Voulez-vous vraiment pouvoir (2)?',
            ]],
            ['* je me sens *', [
                'Parlez-moi davantage de ces sentiments.',
                'Vous sentez-vous souvent (2)?',
                'Que vous rappelle ce sentiment?',
            ]],
            ['* je @croire *', [
                'Le pensez-vous vraiment?',
                'En doutez-vous?',
                'En êtes-vous sûr?',
            ]],
            ['*', [
                'Pouvez-vous préciser?',
                'Dites-vous cela pour une raison particulière?',
                "C'est très intéressant.",
                'Continuez, je vous prie.',
            ]],
        ]],
        ['êtes-vous', 0, [
            ['* êtes-vous *', [
                'Pourquoi vous intéressez-vous à savoir si je suis (2) ou non?',
                'Préféreriez-vous que je ne sois pas (2)?',
                'Pensez-vous parfois que je suis (2)?',
            ]],
        ]],
        ['vous', 0, [
            ['* vous êtes *', [
                "Qu'est-ce qui vous fait penser que je suis (2)?",
                'Cela vous fait-il plaisir de croire que je suis (2)?',
            ]],
            ['*', [
                'Nous parlons de vous, pas de moi.',
                "Vous ne parlez pas vraiment de moi, n'est-ce pas?",
                'Que ressentez-vous maintenant?',
            ]],
        ]],
        ['tu', 0, [['*', ['goto vous']]]],
        ['oui', 0, [
            ['*', ['Vous semblez bien sûr.', 'Vous en êtes certain.', 'Je comprends.']],
        ]],
        ['non', 0, [
            ['*', [
                'Dites-vous non simplement pour être négatif?',
                'Pourquoi pas?',
                'Vous êtes un peu négatif.',
            ]],
        ]],
        ['mon', 2, [
            ['$ * @mon *', [
                'Cela a-t-il un rapport avec le fait que (2) (3)?',
                'Tout à l\'heure, vous avez dit: (2) (3).',
                'Revenons à cela: (2) (3).',
            ]],
            ['* @mon @famille *', [
                'Parlez-moi de votre famille.',
                "Qui d'autre dans votre famille vous vient à l'esprit?",
                '(2) (3)?',
                'À quoi pensez-vous encore quand vous pensez à (2) (3)?',
            ]],
            ['* @mon *', [
                '(2) (3)?',
                'Pourquoi dites-vous cela?',
                'Est-ce important pour vous?',
            ]],
        ]],
        ['ma', 2, [['*', ['goto mon']]]],
        ['mes', 2, [['*', ['goto mon']]]],
        ['pourquoi', 0, [
            ['*', [
                'Pourquoi le demandez-vous?',
                'Cette question vous intéresse-t-elle?',
                'Que voulez-vous vraiment savoir?',
                "Qu'en pensez-vous?",
                'Quelle réponse vous plairait le plus?',
            ]],
        ]],
        ['comment', 0, [['*', ['goto pourquoi']]]],
        ['quand', 0, [['*', ['goto pourquoi']]]],
        ['quoi', 0, [['*', ['goto pourquoi']]]],
        ['parce', 0, [
            ['*', [
                'Est-ce la vraie raison?',
                "D'autres raisons vous viennent-elles à l'esprit?",
                "Cette raison explique-t-elle autre chose?",
            ]],
        ]],
        ['tous', 2, [
            ['* @tous *', [
                'Vraiment, (2)?',
                'Pensez-vous à quelqu\'un en particulier?',
                'Qui, par exemple?',
            ]],
        ]],
        ['personne', 2, [['*', ['goto tous']]]],
        ['toujours', 1, [
            ['*', [
                'Pouvez-vous donner un exemple précis?',
                'Quand?',
                'À quel événement pensez-vous?',
                'Vraiment, toujours?',
            ]],
        ]],
        ['jamais', 1, [['*', ['goto toujours']]]],
        ['semblable', 10, [
            ['*', [
                'De quelle manière?',
                'Quelle ressemblance voyez-vous?',
                'Quels autres liens voyez-vous?',
            ]],
        ]],
        ['différent', 0, [
            ['*', ['En quoi est-ce différent?', 'Quelles différences voyez-vous?']],
        ]],
        ['stress', 3, [
            ['*', [
                "Qu'est-ce qui vous met sous pression, selon vous?",
                'Depuis combien de temps vous sentez-vous ainsi?',
                "Que se passe-t-il d'habitude quand vous vous sentez ainsi?",
            ]],
        ]],
        ['examen', 3, [
            ['*', [
                'Que représentent les examens pour vous?',
                "Que se passerait-il si l'examen se passait mal?",
            ]],
        ]],
        ['seul', 3, [
            ['*', [
                'Vous sentez-vous souvent seul?',
                "Quand vous êtes-vous senti proche de quelqu'un pour la dernière fois?",
            ]],
        ]],
        ['seule', 3, [['*', ['goto seul']]]],
        ['dor*', 2, [
            ['*', ['Parlez-moi de votre sommeil.', "Qu'est-ce qui vous empêche de dormir?"]],
        ]],
        ['sommeil', 2, [['*', ['goto dor*']]]],
        ['travail', 1, [
            ['*', ['Parlez-moi de votre travail.', 'Que ressentez-vous à propos de votre travail?']],
        ]],
    ],
];
