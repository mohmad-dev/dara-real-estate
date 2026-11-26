SELECT 'CREATE DATABASE brokerage_testing'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'brokerage_testing')\gexec
