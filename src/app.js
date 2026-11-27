const express = require('express');
const cors = require('cors');
const helmet = require('helmet');
const morgan = require('morgan');
const { rotaNaoEncontrada, tratarErro } = require('./middlewares/errorHandler');
const authRoutes = require('./routes/authRoutes');
const usuariosRoutes = require('./routes/usuariosRoutes');
const produtosRoutes = require('./routes/produtosRoutes');
const lotesRoutes = require('./routes/lotesRoutes');
const criteriosRoutes = require('./routes/criteriosRoutes');
const checklistsRoutes = require('./routes/checklistsRoutes');
const inspecoesRoutes = require('./routes/inspecoesRoutes');
const naoConformidadesRoutes = require('./routes/naoConformidadesRoutes');
const relatoriosRoutes = require('./routes/relatoriosRoutes');
const { env } = require('./config/env');

function criarApp() {
  const app = express();
  app.use(helmet());
  app.use(cors());
  app.use(express.json({ limit: '1mb' }));
  if (env.nodeEnv !== 'test') app.use(morgan('dev'));

  app.get('/api/saude', (_req, res) => res.json({ status: 'ok' }));
  app.use('/api/auth', authRoutes);
  app.use('/api/usuarios', usuariosRoutes);
  app.use('/api/produtos', produtosRoutes);
  app.use('/api/lotes', lotesRoutes);
  app.use('/api/criterios', criteriosRoutes);
  app.use('/api/checklists', checklistsRoutes);
  app.use('/api/inspecoes', inspecoesRoutes);
  app.use('/api/nao-conformidades', naoConformidadesRoutes);
  app.use('/api/relatorios', relatoriosRoutes);

  app.use(rotaNaoEncontrada);
  app.use(tratarErro);
  return app;
}

module.exports = { criarApp };
