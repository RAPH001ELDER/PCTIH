<?php require_once __DIR__.'/config/bootstrap.php'; $pageTitle='Learning Resources | PCTIH'; require __DIR__.'/includes/header.php';
$q=trim($_GET['q']??''); $category=trim($_GET['category']??'');
$sql="SELECT * FROM resources WHERE published=1"; $params=[];
if($q!==''){$sql.=" AND (title LIKE ? OR description LIKE ?)";$params=["%$q%","%$q%"];} if($category!==''){$sql.=" AND category=?";$params[]=$category;} $sql.=" ORDER BY created_at DESC";
$stmt=$db->prepare($sql);$stmt->execute($params);$items=$stmt->fetchAll();
$categories=$db->query("SELECT DISTINCT category FROM resources WHERE published=1 AND category IS NOT NULL")->fetchAll();
?>
<main><section class="page-hero"><div class="container"><div class="eyebrow">Learning library</div><h1>Resources for every stage</h1><p>Browse materials covering computer literacy, programming, AI, data, networking, cybersecurity, design and digital marketing.</p></div></section>
<section class="section"><div class="container"><form class="search-row"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search resources"><select name="category" style="border:1px solid var(--line);border-radius:8px;padding:11px"><option value="">All categories</option><?php foreach($categories as $c): ?><option <?= $category==$c['category']?'selected':'' ?>><?= e($c['category']) ?></option><?php endforeach;?></select><button class="btn btn-primary">Search</button></form><div class="grid-3"><?php foreach($items as $item): ?><article class="resource-item"><span class="tag"><?= e($item['category']) ?></span><h3><?= e($item['title']) ?></h3><p><?= e($item['description']) ?></p><a class="text-link" href="<?= e($item['url']) ?>" target="_blank" rel="noopener">Open resource →</a></article><?php endforeach; if(!$items):?><div class="card"><h3>No resources found</h3><p>Try a different search or category.</p></div><?php endif;?></div></div></section></main>
<?php require __DIR__.'/includes/footer.php'; ?>
