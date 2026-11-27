const router = require('express').Router();
const asyncHandler = require('../utils/asyncHandler');
const controller = require('../controllers/naoConformidadesController');
const evidencias = require('../controllers/evidenciasController');
const upload = require('../middlewares/upload');
const { autenticar, autorizar } = require('../middlewares/auth');

router.use(autenticar);
router.get('/', asyncHandler(controller.listar));
router.get('/:id', asyncHandler(controller.buscar));
router.post('/', asyncHandler(controller.criar));
router.patch('/:id/status', autorizar('ADMIN', 'GESTOR'), asyncHandler(controller.atualizarStatus));
router.post('/:id/evidencias', upload.single('arquivo'), asyncHandler(evidencias.enviar));
router.get('/:id/evidencias/:evidenciaId', asyncHandler(evidencias.baixar));

module.exports = router;
