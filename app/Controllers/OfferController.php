<?php
/**
 * Controller каталога: разбирает параметры запроса, вызывает модели, передаёт данные в представление.
 * SQL здесь нет (он в моделях), вёрстки тоже нет (она в app/Views).
 */
class OfferController
{
    public function __construct(
        private OfferModel $offers,
        private CategoryModel $categories
    ) {
    }

    /**
     * Каталог предложений. $query — параметры строки запроса ($_GET), передаются из точки входа.
     */
    public function index(array $query): void
    {
        $cat = (int)($query['category'] ?? 0);
        $q = (string)($query['q'] ?? '');
        $type = (string)($query['type'] ?? '');
        if (!isset(OfferModel::TYPES[$type])) {
            $type = '';
        }
        $typeFilter = $type !== '' ? $type : null;
        $sort = (string)($query['sort'] ?? 'new');
        if (!in_array($sort, ['new', 'old', 'title'], true)) {
            $sort = 'new';
        }

        $pg = paginate($this->offers->countActive($cat ?: null, $q, $typeFilter), (int)($query['page'] ?? 1));
        $offers = $this->offers->getActive($cat ?: null, $q, $pg['size'], $pg['offset'], $sort, $typeFilter);

        // данные для представления
        $categories = $this->categories->all();
        $types = OfferModel::TYPES;
        $base = ['q' => $q, 'category' => $cat, 'type' => $type, 'sort' => $sort];
        $pageUrl = fn(int $p): string => 'index.php?' . http_build_query($base + ['page' => $p]);

        page_header('Каталог');
        require __DIR__ . '/../Views/offers/index.php';
        page_footer();
    }
}
