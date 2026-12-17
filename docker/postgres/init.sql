SELECT 'CREATE DATABASE spmjm_testing'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'spmjm_testing')\gexec
