const router = require('express').Router();
const asyncHandler = require('../utils/asyncHandler');
const controller = require('../controllers/relatoriosController');
const { autenticar, autorizar } = require('../middlewares/auth');

router.use(autenticar, autorizar('ADMIN', 'GESTOR'));
router.get('/indicadores', asyncHandler(controller.indicadores));
router.get('/dashboard', asyncHandler(controller.dadosDashboard));
router.get('/inspecoes', asyncHandler(controller.relatorioInspecoes));

module.exports = router;
