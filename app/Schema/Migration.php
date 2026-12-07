<?php

namespace Schema;

use PDO;
use Kanboard\Core\Security\Token;

function migrate_default_swimlane(PDO $pdo)
{
    $projects = get_all_projects($pdo);

    foreach ($projects as $project) {
        if (empty($project['default_swimlane'])) {
            $project['default_swimlane'] = 'Default swimlane';
        }

        $rq = $pdo->prepare('SELECT 1 FROM swimlanes WHERE name=? AND project_id=?');
        $rq->execute(array($project['default_swimlane'], $project['id']));

        if ($rq->fetchColumn()) {
            $project['default_swimlane'] = $project['default_swimlane'].' (Default swimlane)';
        }

        // Create new default swimlane
        $rq = $pdo->prepare('INSERT INTO swimlanes (project_id, name, is_active, position) VALUES (?, ?, ?, ?)');
        $rq->execute(array(
            $project['id'],
            $project['default_swimlane'],
            (int) $project['show_default_swimlane'],
            $project['show_default_swimlane'] == 1 ? 1 : 0,
        ));

        $swimlaneId = get_last_insert_id($pdo);

        // Reorder swimlanes if the default one was active
        if ($project['show_default_swimlane']) {
            $rq = $pdo->prepare("UPDATE swimlanes SET position=position+1 WHERE project_id=? AND is_active='1' AND id!=?");
            $rq->execute(array(
                $project['id'],
                $swimlaneId,
            ));
        }

        // Move all tasks to new swimlane
        $rq = $pdo->prepare("UPDATE tasks SET swimlane_id=? WHERE swimlane_id='0' AND project_id=?");
        $rq->execute(array(
            $swimlaneId,
            $project['id'],
        ));

        // Migrate automatic actions
        $rq = $pdo->prepare("SELECT action_has_params.id FROM action_has_params LEFT JOIN actions ON actions.id=action_has_params.action_id WHERE project_id=? AND name='swimlane_id' AND value='0'");
        $rq->execute(array($project['id']));
        $ids = $rq->fetchAll(PDO::FETCH_COLUMN, 0);

        $rq = $pdo->prepare("UPDATE action_has_params SET value=? WHERE id=?");

        foreach ($ids as $id) {
            $rq->execute(array($swimlaneId, $id));
        }
    }
}

function get_all_projects(PDO $pdo)
{
    $rq = $pdo->prepare('SELECT * FROM projects');
    $rq->execute();
    return $rq->fetchAll(PDO::FETCH_ASSOC);
}

function get_last_insert_id(PDO $pdo)
{
    if (DB_DRIVER === 'postgres') {
        $rq = $pdo->prepare('SELECT LASTVAL()');
        $rq->execute();
        return $rq->fetchColumn();
    }

    return $pdo->lastInsertId();
}

function rotate_leaked_tokens(PDO $pdo)
{
    $tokens = array(
        '083531659240f36021edc73a4ed3920646ef8798b798c5894e2277f048a2',
        '0f9e776201c7e58f8b3c3867af69e91548e4eb887563c053e76162b9464e',
        '0fde96ab43568a586f9e4ab95e6a38e7a955dcc6124a073f023e951a4197',
        '14ff430cbc64fa931040553fda6580778dd04541a5ecfc045a836a51f421',
        '19ffd9709d03ce50675c3a43d1c49c1ac207f4bc45f06c5b2701fbdf8929',
        '1a9fe6b6651d4f17db363279ec08b6b44c8ee4f205d0c9527848a648436c',
        '1aff324d30632aaed0d4f4dc1281be0d5bbc7b4fcddccc4badcd6c8f3d43',
        '1d62395a742260738a406789366a84138ced50a1be62e8862c5cf8d0a561',
        '1ff45d3f47d1dc00a9bd51a335d2fe705714e4c4073d486c2c8e6e161c28',
        '207d1aaeb9d6d5c01f9ef1e6d61baca86c4c66fdd0b95e76b5c5953681e4',
        '25b8b8204e355c76e47df6205abfad3925898eaa709a289342bbafa1df87',
        '261e6e871a415183978e3a25f65ddb63c93e680931bef4c6b1728ed1a07c',
        '280c9d5ea16323d0edb1bbf9409ffbc7c23bfd65ae0a1a00fe7236d11536',
        '296892f9c821909a92df539b028fdb384e47c9f7a34a8f9cad598e0edbba',
        '29877f0b69d230e57bee9d02e0aa9034a69f7a2c0ba1e3b5d3b390241f36',
        '2e3e9c804be85c221394727a142e6e45f1f3bfaa3ab85576d5d555ea661a',
        '32387b121de8fe6031a6b71b7b1b9cae411a909539aa9d494cf69ac5f2ee',
        '32cf0d4f136c1adffb9475b9a4c910f3231dcac5c44777eb467f0e714e51',
        '3387e930ebe3984d59eac1fb07bb112916c846cfe2f01b513349c24fc045',
        '36e88ee4ad58bc71a7879d8cadac15142fdd25550f4910b8ec8c7525730c',
        '3783f814662e83f1ebe9ada40314f93a6e75688fe7e04a3820e4078966f0',
        '37d92e3bc7e2ede57948401870a1ab70d59265930853fd65954ca22a09ed',
        '382dae506e2bd5a4e45709c275827b0bbc7bee9f683b2320c78299deb36e',
        '384d5b69ffd7315f2cf1eef2c170b5ed0dbf6d2a2e63462e39dca5d24db2',
        '3f0a1683800e9104b6e8ec15cb254738eebf24028f2169546e17fa2a3801',
        '4064ef3d26efa9a0ff78fa7067d8bb9d99323455128edd89e9dc7c53ed76',
        '4068b2e47aafbe0d16602d53b1a9f02466b4f9ff89a94858af9e9f959b92',
        '47d1d896b6612234c7543eb3f3a09a0a669f77a079d13ad3d810ccb79896',
        '4e05046a5cb5b907da712ab02af98e9752da48bfacc0a625c4c08493bc8f',
        '4f0986fa4a12fab97e0f54615c40a87e74a1e0ac65a8486b0710b5ff6a8d',
        '5682955e965bd0cd7618559a25131fe6094d9fff3bb56c31291d64991353',
        '5713f6ffb5fdef788497bf45e43cedaeff565135f8ad3a5015ab338f5251',
        '5739f13ff6db190c5983328d7bed8aff703b7e78236890e9030888194121',
        '5e51f5e81b816fe52594c692abc6ab51c53024048953e0a312d378ebda7e',
        '60a9320b2835f6fa01f6ec445212e3eb6d919887a81a0414d9928d908315',
        '67545fef6a0a3f43d60c7d57632d6e4af9930f064c12e72266b1c9b42381',
        '686b427497298001641d9d300d53b0b23da6a4a2cc0ce17d24d346219fca',
        '6c0a16d06e31add3ca1ca8713a69c6b410f72c80fd49cdfe27c4a62eef13',
        '7a9d4cd8c7fc4d52c60f01b775d4f2bd6e186d2e44f5b3723157b8eb372b',
        '7b7306fb38aa10046043df6e9631f51193ef58dc14b0b62836d00b2bb03e',
        '8381164131e3995ca17c754a5b0cf7039d66b9f389b80250978de9fcf2f5',
        '85b9f242e49f4c50176591a2f9b812c626384b89ff985a02068455a5be07',
        '864a110558759aa439bce24b9ecd6ef3beadc06ecc167aaa01106f3cd872',
        '8687190194e06d34c2cd84a57b36f67696c971c2f8e453f96e59eccb8e73',
        '8814fa59e03411e82772826d166f5cf444324efefcf334ae64b4921d53f3',
        '8e6d6c81e25529d4d83e8b30385922ce1a99af3908743e888aa87344f8f3',
        '94aa75d5d88c8e7084721c3a1c97c06630f494a31741f8cf3b6d9eadf6a1',
        '99225408c1094eead14b25dbe9f7254ec233bd54aea02b8dff7e7d25ae50',
        '9c55053ae1d523893efc820e2e8338c4cf47f5c6c2c26861fec637eba62b',
        '9dc22b7faf57e4a9978c7ee30ce7ff85763fe3ebe5d595967a283610a321',
        'a41accd9dabc3d45a3d26de5edd5c43b3b0082cabebfbc7a175b8d6b2e5a',
        'a5ee9b5e8a97d1da2b725d5f3d66caec8b5fe195968c33f8081badd17c35',
        'aaed762f4f6b0860902af0e2a87e5ad3427d24ff9e3ce8a2e0b005b58dfc',
        'af0d1f150c4f64ad61dcfdd28d5544c767656994c05bce919ca4c78ab704',
        'af33e30de765b4eb6ac9eea6243e8edac9acfe7afb9df3c3d7e6eff696f9',
        'b0a6f56fe236fc9639fc6914e92365aa627d95cd790aa7e0c5a3ebebf844',
        'b428b1088a5ee28730a8405774084f7a35f27f2a218cdb63582f99c008ee',
        'b64911d9b61ea71adada348105281e16470e268fce7cb9bf1895958d4bbc',
        'b652b0d2d3e086025f8c3b6797f571b2139ea7bbfdca534f680ba7e41a32',
        'b97b4abc7e8f0e0569bdad8cb54f7fb1931615932e552fa255f87a3e1360',
        'bb74b2b3d79f562520d1f495b6c0c1f9ff1d996d1d60374fd67b47637239',
        'bc20677f12faa32d9426af9a31041b8576c13f4ab54b641bae955112ae79',
        'c12181512f9cfd66a6b2af4edf199390b922bbb8a259dc5397c2329ed47c',
        'c16b1c5896b258409a5eb344152b5b33c8ef4c58902bc543fc1348c37975',
        'c57a6cb1789269547b616454e4e2f06d3de0514f83baf8fa5b5a8af44a08',
        'c7caaf8f87ad391800e3989d7abfd98a6066a6f801fc151012bb5c4ee3cb',
        'c8f53c0bcd8aead902ad04f180ffafd7889b9c0062c2d510e2297ef543b8',
        'c95cf0a67507ca68cc93f717bb78ac5dfaf0c73d38ab159fc73038aa19d9',
        'c9a7c2a4523f1724b2ca047c5685f8e2b26bba47eb69baf4f22d5d50d837',
        'ca57fbbc9e17d00a1ca8c2e45d8dc5d1b54ede740f72709bae2e8de26fbd',
        'ca7200b622dc8483622f83088ccc5c337fce75b6ce2d8f33f92e391a1348',
        'caef28d453c52e4fdc0fd4ce4456698e242d839b496cc1fc580b291b7b47',
        'ccff8d37146322410479c8c6707cdaddde840af28ccbd6fbb5a7d7908844',
        'cd9c46c6bdaa6afc49b3385dabe0b78c059bc124b1f72c2f47c9ca604cf1',
        'ce57483b40f4b618e5c7e5fcb9cf7727ef1c95ad58858780be9a7636e0f4',
        'd5afda7f7444f8600138b276ae9a3d1e36781c3111ed35a55fc1a3ca3ff5',
        'dbbf966938e4400746ebcb2337bb4a3cdce0bab2dd053d57dbbc243ccc9d',
        'dc12854fc4c1526078a806aa7f7b7e802d3ccb45d90e8d5fe1bc98fa402e',
        'dcae89653bfd780f56a5c2ffabc54174bcdd877940e97eaa5d800b35df0c',
        'e0d3e2613a79f1d751135f4a4d6c3e5b869348db229e57f706b5b54fc3c7',
        'e8a7a983f25efa80e203d44a832c9570a5083d3fefa91366989c00e931d0',
        'e9b892140931a1b5deb2ab4a5347a65b985ca766c79956e6733529697708',
        'eb478afd6da3ca2b1bda2e5ef2b47d83f0ebdeef5cdebc02e01d5b568835',
        'f149956cb60c88d01123a28964fc035b1ce4513be454f2a85fe6b4ca3758',
        'f63bd25c2e952d78b70f178fd96b4207ef29315ca73d308af37c02d8d51f',
        'f9ae1d30899c88091642f4e996ff97b1e5db516b5edd256793246b18b637',
    );

    $rq = $pdo->prepare('UPDATE settings SET value=? WHERE value=?');

    foreach ($tokens as $token) {
        $rq->execute(array(Token::getToken(), $token));
    }
}
